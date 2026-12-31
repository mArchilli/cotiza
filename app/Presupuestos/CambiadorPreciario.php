<?php

namespace App\Presupuestos;

use App\Enums\ModoPrecio;
use App\Models\ItemPrecio;
use App\Models\Preciario;
use App\Models\PreciarioVersion;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Pasa un presupuesto a la versión vigente de un preciario: el otro (cambio de
 * preciario) o el suyo (actualización de precios). La vista previa y la
 * aplicación salen del mismo plan.
 */
class CambiadorPreciario
{
    public const CAMBIA = 'cambia';

    public const PRECIO_PROPIO = 'precio_propio';

    public const SIN_CAMBIOS = 'sin_cambios';

    public function __construct(private CalculadoraPresupuesto $calculadora, private FichaPresupuesto $ficha) {}

    /**
     * No escribe nada.
     *
     * @return array<string, mixed>
     */
    public function vistaPrevia(Presupuesto $presupuesto, Preciario $destino): array
    {
        $version = $this->versionDestino($presupuesto, $destino);
        $plan = $this->planear($presupuesto, $version);

        $lineas = [];
        foreach ($plan as $paso) {
            $lineas[$paso['fila']->id] = LineaCalculo::de((clone $paso['fila'])->fill($paso['cambios']));
        }

        try {
            $despues = $this->calculadora->calcular(
                $lineas,
                $presupuesto->ajuste_tipo,
                $presupuesto->ajuste_valor,
                $presupuesto->honorarios_tipo,
                $presupuesto->honorarios_valor,
            );
        } catch (ErrorCalculo $error) {
            $this->fallar($error->getMessage());
        }

        $diferencia = bcsub($despues->total, $presupuesto->total, 2);
        $estados = array_count_values(array_column($plan, 'estado'));

        return [
            'actual' => [
                'preciario' => $presupuesto->preciario->nombre,
                'mesBase' => $presupuesto->version->mes_base->toDateString(),
            ],
            'destino' => [
                'preciarioId' => $destino->id,
                'preciario' => $destino->nombre,
                'versionId' => $version->id,
                'mesBase' => $version->mes_base->toDateString(),
            ],
            'antes' => ['subtotal' => $presupuesto->subtotal, 'total' => $presupuesto->total],
            'despues' => ['subtotal' => $despues->subtotal, 'total' => $despues->total],
            'diferencia' => [
                'pesos' => $diferencia,
                'porcentaje' => bccomp($presupuesto->total, '0', 2) === 0
                    ? null
                    : $this->porcentaje($diferencia, $presupuesto->total),
            ],
            'cuenta' => [
                'cambian' => $estados[self::CAMBIA] ?? 0,
                'precioPropio' => $estados[self::PRECIO_PROPIO] ?? 0,
                'sinCambios' => $estados[self::SIN_CAMBIOS] ?? 0,
            ],
            'items' => array_map(fn (array $paso) => [
                'id' => $paso['fila']->id,
                'codigo' => $paso['fila']->codigo,
                'designacion' => $paso['fila']->designacion,
                'unidad' => $paso['fila']->unidad,
                'modo' => $paso['fila']->modo_precio->value,
                'estado' => $paso['estado'],
                'anterior' => $paso['anterior'],
                'nuevo' => $paso['nuevo'],
            ], $plan),
        ];
    }

    /**
     * @param  int|null  $versionVista  la que se mostró en la vista previa: si mientras
     *                                  tanto cambió la vigente, no se aplica a ciegas.
     * @return int cuántos ítems quedaron para revisar
     */
    public function aplicar(Presupuesto $presupuesto, Preciario $destino, ?int $versionVista = null): int
    {
        try {
            return DB::transaction(function () use ($presupuesto, $destino, $versionVista) {
                $actual = Presupuesto::whereKey($presupuesto->id)->lockForUpdate()->firstOrFail();
                Gate::authorize('update', $actual);
                $version = $this->versionDestino($actual, $destino);

                if ($versionVista !== null && $version->id !== $versionVista) {
                    $this->fallar('Se cargaron precios nuevos mientras revisabas. Volvé a mirar la vista previa.');
                }

                $plan = $this->planear($actual, $version);

                foreach ($plan as $paso) {
                    $paso['fila']->fill($paso['cambios'])->save();
                }

                $actual->forceFill(['preciario_id' => $destino->id, 'preciario_version_id' => $version->id])->save();
                $this->calculadora->recalcular($actual);
                $presupuesto->setRawAttributes($actual->getAttributes(), true)->unsetRelations();

                return count(array_filter($plan, fn (array $paso) => $paso['estado'] === self::PRECIO_PROPIO));
            });
        } catch (ErrorCalculo $error) {
            $this->fallar($error->getMessage());
        }
    }

    private function versionDestino(Presupuesto $presupuesto, Preciario $destino): PreciarioVersion
    {
        // Un preciario desactivado no se puede elegir, pero quien ya lo usa puede actualizarlo.
        if (! $destino->activo && $destino->id !== $presupuesto->preciario_id) {
            $this->fallar('Ese preciario no está disponible.');
        }

        $version = $destino->versionVigente()->first();

        if (! $version) {
            $this->fallar("{$destino->nombre} no tiene una versión vigente.");
        }

        if ($version->id === $presupuesto->preciario_version_id) {
            $this->fallar('El presupuesto ya usa esos precios.');
        }

        return $version;
    }

    /**
     * Qué le pasa a cada ítem al cambiar de versión.
     *
     * @return list<array{fila: PresupuestoItem, cambios: array<string, mixed>, estado: string, anterior: ?string, nuevo: ?string}>
     */
    private function planear(Presupuesto $presupuesto, PreciarioVersion $version): array
    {
        $items = $this->ficha->enOrden($presupuesto->items()->with('rubro')->get());
        $precios = ItemPrecio::where('preciario_version_id', $version->id)
            ->whereIn('item_id', $items->pluck('item_id')->filter())
            ->pluck('precio_unitario', 'item_id');

        return $items->map(function (PresupuestoItem $fila) use ($precios) {
            // Lo que se está cobrando hoy por este ítem.
            $vigente = $fila->modo_precio === ModoPrecio::TotalManual ? $fila->total_manual : $fila->precioUnitario();
            $paso = ['fila' => $fila, 'cambios' => [], 'estado' => self::SIN_CAMBIOS, 'anterior' => $vigente, 'nuevo' => $vigente];

            if ($fila->item_id === null) {
                return $paso;
            }

            $precio = $precios[$fila->item_id] ?? null;
            $precio = $precio === null ? null : bcadd($precio, '0', 4);
            $paso['cambios'] = ['precio_unitario_preciario' => $precio];

            if ($fila->modo_precio !== ModoPrecio::Preciario) {
                return $paso;
            }

            if ($precio === null || bccomp($precio, '0', 4) <= 0) {
                // Se queda con el precio que tenía, a la vista: el total no baja a cero en silencio.
                $paso['cambios'] += [
                    'modo_precio' => ModoPrecio::UnitarioManual,
                    'precio_unitario_manual' => $vigente,
                    'revisar_precio' => true,
                ];
                $paso['estado'] = self::PRECIO_PROPIO;

                return $paso;
            }

            $paso['nuevo'] = $precio;
            $paso['estado'] = bccomp($vigente ?? '0', $precio, 4) === 0 ? self::SIN_CAMBIOS : self::CAMBIA;

            return $paso;
        })->values()->all();
    }

    /** A 2 decimales, con la mitad alejándose del cero. */
    private function porcentaje(string $diferencia, string $base): string
    {
        $valor = bcdiv(bcmul($diferencia, '100', 2), $base, 6);

        return bcadd($valor, str_starts_with($valor, '-') ? '-0.005' : '0.005', 2);
    }

    private function fallar(string $mensaje): never
    {
        throw ValidationException::withMessages(['preciario_id' => $mensaje]);
    }
}
