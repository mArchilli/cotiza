<?php

namespace App\Presupuestos;

use App\Enums\TipoAjuste;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Subir o bajar el total. El ajuste se calcula siempre sobre el total sin ajuste:
 * uno nuevo reemplaza al anterior.
 */
class AjustePresupuesto
{
    private const TOTAL_MAXIMO = '1000000000000000';

    public function __construct(private CalculadoraPresupuesto $calculadora) {}

    /**
     * Cómo quedaría, sin escribir nada.
     *
     * @return array{actual: string, nuevo: string, sinAjuste: string}
     */
    public function probar(Presupuesto $presupuesto, TipoAjuste $tipo, string $valor): array
    {
        $resultado = $this->calcular($presupuesto, $tipo, $valor);

        return [
            'actual' => $presupuesto->total,
            'nuevo' => $resultado->total,
            'sinAjuste' => $this->totalSinAjuste($presupuesto),
        ];
    }

    /** @param  string  $valor  con signo: negativo baja */
    public function aplicar(Presupuesto $presupuesto, TipoAjuste $tipo, string $valor): void
    {
        $this->guardar($presupuesto, $tipo, $valor);
    }

    public function quitar(Presupuesto $presupuesto): void
    {
        $this->guardar($presupuesto, null, null);
    }

    /** El total general que habría sin ajuste: obra más honorarios. */
    public function totalSinAjuste(Presupuesto $presupuesto): string
    {
        return bcadd($presupuesto->subtotal, $this->calculadora->honorarios(
            $presupuesto->subtotal,
            $presupuesto->honorarios_tipo,
            $presupuesto->honorarios_valor,
        ), 2);
    }

    private function guardar(Presupuesto $presupuesto, ?TipoAjuste $tipo, ?string $valor): void
    {
        DB::transaction(function () use ($presupuesto, $tipo, $valor) {
            $actual = Presupuesto::whereKey($presupuesto->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('update', $actual);

            if ($tipo !== null) {
                $this->calcular($actual, $tipo, $valor);
            }

            $actual->forceFill(['ajuste_tipo' => $tipo, 'ajuste_valor' => $valor])->save();
            $this->calculadora->recalcular($actual);
            $presupuesto->setRawAttributes($actual->getAttributes(), true);
        });
    }

    private function calcular(Presupuesto $presupuesto, TipoAjuste $tipo, string $valor): ResultadoCalculo
    {
        $lineas = $presupuesto->items()->get()
            ->mapWithKeys(fn (PresupuestoItem $item) => [$item->id => LineaCalculo::de($item)])
            ->all();

        try {
            $resultado = $this->calculadora->calcular(
                $lineas,
                $tipo,
                $valor,
                $presupuesto->honorarios_tipo,
                $presupuesto->honorarios_valor,
            );
        } catch (ErrorCalculo $error) {
            $this->fallar($error->getMessage().' Probá con un número más chico.');
        }

        if (bccomp($resultado->subtotal, '0', 2) === 0) {
            $this->fallar('Todavía no hay importes para subir o bajar. Volvé a editar y cargá las cantidades.');
        }

        if (bccomp($resultado->total, self::TOTAL_MAXIMO, 2) > 0) {
            $this->fallar('El total quedaría demasiado grande. Probá con un número más chico.');
        }

        return $resultado;
    }

    private function fallar(string $mensaje): never
    {
        throw ValidationException::withMessages(['valor' => $mensaje]);
    }
}
