<?php

namespace App\Presupuestos;

use App\Enums\ModoPrecio;
use App\Enums\TipoAjuste;
use App\Enums\TipoHonorarios;
use App\Models\Presupuesto;
use Illuminate\Support\Facades\DB;

/** Todo con bcmath sobre strings: ningún importe pasa por float. */
class CalculadoraPresupuesto
{
    /**
     * El orden importa: importes base, ajuste global (se reparte solo entre los
     * ítems), total de obra, honorarios sobre ese total y total general.
     *
     * @param  array<int|string, LineaCalculo>  $lineas  en el orden del presupuesto
     *
     * @throws ErrorCalculo
     */
    public function calcular(
        array $lineas,
        ?TipoAjuste $tipo = null,
        ?string $valor = null,
        ?TipoHonorarios $honorariosTipo = null,
        ?string $honorariosValor = null,
    ): ResultadoCalculo {
        $base = array_map($this->importeBase(...), $lineas);
        $subtotal = $this->sumar($base);
        $finales = $base;
        $totalObra = $subtotal;

        if ($tipo !== null && $valor !== null) {
            $totalObra = $this->objetivo($subtotal, $tipo, $valor);
            $finales = $this->repartir($base, $subtotal, $totalObra);
        }

        $honorarios = $this->honorarios($totalObra, $honorariosTipo, $honorariosValor);

        return new ResultadoCalculo($base, $finales, $subtotal, $totalObra, $honorarios, bcadd($totalObra, $honorarios, 2));
    }

    /** El porcentaje es sobre el total de obra, a 2 decimales; el monto, tal cual. */
    public function honorarios(string $totalObra, ?TipoHonorarios $tipo, ?string $valor): string
    {
        if ($tipo === null || $valor === null) {
            return '0.00';
        }

        return $tipo === TipoHonorarios::Monto
            ? $this->redondear($valor)
            : $this->redondear(bcdiv(bcmul($totalObra, $valor, 6), '100', 8));
    }

    /** Recalcula y guarda los importes y totales de un presupuesto. */
    public function recalcular(Presupuesto $presupuesto): void
    {
        DB::transaction(function () use ($presupuesto) {
            $actual = Presupuesto::whereKey($presupuesto->getKey())->lockForUpdate()->firstOrFail();
            $items = $actual->items()->get()->keyBy('id');

            $resultado = $this->calcular(
                $items->map(LineaCalculo::de(...))->all(),
                $actual->ajuste_tipo,
                $actual->ajuste_valor,
                $actual->honorarios_tipo,
                $actual->honorarios_valor,
            );

            foreach ($items as $id => $item) {
                $item->forceFill([
                    'importe_base' => $resultado->importesBase[$id],
                    'importe_final' => $resultado->importesFinales[$id],
                ])->save();
            }

            $actual->forceFill([
                'subtotal' => $resultado->subtotal,
                'total_obra' => $resultado->totalObra,
                'honorarios_importe' => $resultado->honorarios,
                'total' => $resultado->total,
            ])->save();
        });

        $presupuesto->refresh();
    }

    /** El total de un ítem antes del ajuste. Es la única cuenta: nadie más la hace. */
    public function importeBase(LineaCalculo $linea): string
    {
        if ($linea->modo === ModoPrecio::TotalManual) {
            return $this->redondear($linea->totalManual ?? '0');
        }

        $unitario = $linea->modo === ModoPrecio::UnitarioManual ? $linea->unitarioManual : $linea->unitarioPreciario;

        // Cantidad hasta 4 decimales y unitario hasta 10: con 14 el producto es exacto.
        return $this->redondear(bcmul($linea->cantidad ?? '0', $unitario ?? '0', 14));
    }

    private function objetivo(string $subtotal, TipoAjuste $tipo, string $valor): string
    {
        if ($tipo === TipoAjuste::Monto) {
            if (bccomp($subtotal, '0', 2) === 0) {
                throw new ErrorCalculo('No se puede ajustar por monto un presupuesto con subtotal $ 0.');
            }

            $objetivo = bcadd($subtotal, $this->redondear($valor), 2);
        } else {
            $objetivo = $this->redondear(bcdiv(bcmul($subtotal, bcadd('100', $valor, 4), 6), '100', 8));
        }

        if (bccomp($objetivo, '0', 2) < 0) {
            throw new ErrorCalculo('El ajuste deja el total en negativo.');
        }

        return $objetivo;
    }

    /**
     * Escala cada importe por objetivo / subtotal. La diferencia de redondeo la
     * absorbe el último ítem con importe (uno en $ 0 tiene que seguir en $ 0); si
     * lo dejara en negativo, el resto pasa al anterior.
     */
    private function repartir(array $base, string $subtotal, string $objetivo): array
    {
        if (bccomp($subtotal, '0', 2) === 0) {
            return $base;
        }

        // Se multiplica antes de dividir para no perder precisión en el factor.
        $finales = array_map(
            fn (string $importe) => $this->redondear(bcdiv(bcmul($importe, $objetivo, 4), $subtotal, 8)),
            $base,
        );

        $diferencia = bcsub($objetivo, $this->sumar($finales), 2);

        foreach (array_reverse(array_keys($finales)) as $clave) {
            if (bccomp($diferencia, '0', 2) === 0) {
                break;
            }

            if (bccomp($base[$clave], '0', 2) === 0) {
                continue;
            }

            $nuevo = bcadd($finales[$clave], $diferencia, 2);
            $diferencia = bccomp($nuevo, '0', 2) < 0 ? $nuevo : '0';
            $finales[$clave] = bccomp($nuevo, '0', 2) < 0 ? '0.00' : $nuevo;
        }

        return $finales;
    }

    private function sumar(array $importes): string
    {
        return array_reduce($importes, fn (string $suma, string $importe) => bcadd($suma, $importe, 2), '0.00');
    }

    /** A 2 decimales, con la mitad alejándose del cero. */
    private function redondear(string $numero): string
    {
        $mitad = str_starts_with($numero, '-') ? '-0.005' : '0.005';
        $redondeado = bcadd($numero, $mitad, 2);

        return $redondeado === '-0.00' ? '0.00' : $redondeado;
    }
}
