<?php

namespace App\Presupuestos;

use App\Enums\ModoPrecio;
use App\Models\Item;
use App\Models\ItemPrecio;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Los cambios sobre los ítems. Cada uno recalcula en la misma transacción. */
class EditorItems
{
    /** Más que esto en una sola fila es un error de tipeo, y no entraría en la base. */
    private const IMPORTE_MAXIMO = '10000000000000';

    /** Los mismos 12 enteros que se aceptan al escribirlo. */
    private const UNITARIO_MAXIMO = '1000000000000';

    public function __construct(private CalculadoraPresupuesto $calculadora) {}

    /**
     * Copia la partida del catálogo con el precio de la versión del presupuesto.
     * Si ya estaba, devuelve la fila existente.
     *
     * @return array{PresupuestoItem, bool} la fila y si ya estaba
     */
    public function agregar(Presupuesto $presupuesto, Item $item): array
    {
        return $this->cambiar($presupuesto, function () use ($presupuesto, $item) {
            if ($existente = $presupuesto->items()->where('item_id', $item->id)->first()) {
                return [$existente, true];
            }

            $precio = ItemPrecio::where('preciario_version_id', $presupuesto->preciario_version_id)
                ->where('item_id', $item->id)
                ->value('precio_unitario');
            $sinPrecio = $precio === null || bccomp($precio, '0', 4) === 0;

            return [$this->nuevaFila($presupuesto, [
                'item_id' => $item->id,
                'rubro_id' => $item->rubro_id,
                'codigo' => $item->codigo,
                'designacion' => $item->designacion,
                'unidad' => $item->unidad,
                'modo_precio' => $sinPrecio ? ModoPrecio::UnitarioManual : ModoPrecio::Preciario,
                'precio_unitario_preciario' => $precio,
            ]), false];
        });
    }

    public function agregarLibre(Presupuesto $presupuesto, array $datos): PresupuestoItem
    {
        return $this->cambiar($presupuesto, fn () => $this->nuevaFila($presupuesto, $datos));
    }

    public function actualizar(Presupuesto $presupuesto, PresupuestoItem $fila, array $datos): void
    {
        $modo = ModoPrecio::from($datos['modo_precio']);

        $this->cambiar($presupuesto, function () use ($fila, $modo, $datos) {
            // Bajo el bloqueo: un cambio de preciario pudo haber tocado la fila.
            $fila->refresh();

            if ($modo === ModoPrecio::Preciario && $fila->precio_unitario_preciario === null) {
                throw ValidationException::withMessages(['modo_precio' => 'Este ítem no está en la lista de precios. Escribí tu precio.']);
            }

            if ($fila->revisar_precio && $this->tocaElPrecio($fila, $modo, $datos)) {
                $fila->revisar_precio = false;
            }

            $fila->fill($datos)->save();
        });
    }

    /**
     * Un ítem cargado a mano. Si cambia entre precio por unidad y precio total
     * sin un precio nuevo, conserva el total.
     */
    public function actualizarManual(Presupuesto $presupuesto, PresupuestoItem $fila, array $datos): void
    {
        $this->cambiar($presupuesto, function () use ($fila, $datos) {
            $fila->refresh();
            $antes = $fila->modo_precio;
            $total = $this->calculadora->importeBase(LineaCalculo::de($fila));

            $fila->fill($datos);
            $modo = $fila->modo_precio;
            [$propio, $otro] = $modo === ModoPrecio::UnitarioManual
                ? ['precio_unitario_manual', 'total_manual']
                : ['total_manual', 'precio_unitario_manual'];

            if ($modo !== $antes && ! array_key_exists($propio, $datos)) {
                $fila->{$propio} = $modo === ModoPrecio::TotalManual ? $total : $this->porUnidad($total, $fila->cantidad);
            }

            $fila->{$otro} = null;
            $fila->save();
        });
    }

    /** total / cantidad a 10 decimales, la mitad hacia arriba. */
    private function porUnidad(string $total, string $cantidad): string
    {
        $unitario = bcadd(bcdiv($total, $cantidad, 12), '0.00000000005', 10);

        if (bccomp($unitario, self::UNITARIO_MAXIMO, 10) >= 0) {
            throw ValidationException::withMessages(['modo_precio' => 'El precio por unidad da un número demasiado grande.']);
        }

        return $unitario;
    }

    /** Cambiar solo la cantidad no cuenta como haber revisado el precio. */
    private function tocaElPrecio(PresupuestoItem $fila, ModoPrecio $modo, array $datos): bool
    {
        if ($modo !== $fila->modo_precio) {
            return true;
        }

        foreach (['precio_unitario_manual', 'total_manual'] as $campo) {
            if (! array_key_exists($campo, $datos)) {
                continue;
            }

            [$antes, $ahora] = [$fila->{$campo}, $datos[$campo]];

            if ($antes === null || $ahora === null ? $antes !== $ahora : bccomp($antes, $ahora, 10) !== 0) {
                return true;
            }
        }

        return false;
    }

    public function darPorRevisado(Presupuesto $presupuesto, PresupuestoItem $fila): void
    {
        $this->cambiar($presupuesto, fn () => $fila->forceFill(['revisar_precio' => false])->save());
    }

    public function quitar(Presupuesto $presupuesto, PresupuestoItem $fila): void
    {
        $this->cambiar($presupuesto, fn () => $fila->delete());
    }

    /**
     * Deja la fila en esa posición (desde 1) y renumera. Recalcula porque el
     * resto del ajuste lo absorbe el último ítem.
     */
    public function mover(Presupuesto $presupuesto, PresupuestoItem $fila, int $posicion): void
    {
        $this->cambiar($presupuesto, function () use ($presupuesto, $fila, $posicion) {
            $filas = $presupuesto->items()->get();
            $movida = $filas->firstWhere('id', $fila->id);
            $orden = $filas->reject(fn (PresupuestoItem $f) => $f->id === $fila->id)->values();
            $orden->splice(min($posicion, $filas->count()) - 1, 0, [$movida]);

            foreach ($orden as $i => $item) {
                $item->update(['orden' => $i + 1]);
            }
        });
    }

    private function nuevaFila(Presupuesto $presupuesto, array $datos): PresupuestoItem
    {
        return $presupuesto->items()->create($datos + ['orden' => (int) $presupuesto->items()->max('orden') + 1]);
    }

    private function cambiar(Presupuesto $presupuesto, Closure $cambio): mixed
    {
        try {
            return DB::transaction(function () use ($presupuesto, $cambio) {
                // Bloqueado: dos altas simultáneas no pueden duplicar un ítem.
                // Se releen los datos: la versión del preciario puede haber cambiado.
                $actual = Presupuesto::whereKey($presupuesto->id)->lockForUpdate()->firstOrFail();
                $presupuesto->setRawAttributes($actual->getAttributes(), true);
                // De nuevo, ya bloqueado: pudo aprobarse recién.
                Gate::authorize('update', $presupuesto);

                $resultado = $cambio();
                $this->controlarTamanio($presupuesto);
                $this->calculadora->recalcular($presupuesto);
                // "Última modificación" cuenta aunque el total no cambie.
                $presupuesto->touch();

                return $resultado;
            });
        } catch (ErrorCalculo $error) {
            // Pasa con un ajuste por monto, al bajar o quitar importes.
            throw ValidationException::withMessages([
                'ajuste' => $error->getMessage().' Quitá primero el ajuste desde la vista previa.',
            ]);
        }
    }

    private function controlarTamanio(Presupuesto $presupuesto): void
    {
        foreach ($presupuesto->items()->get() as $fila) {
            $importe = $fila->modo_precio === ModoPrecio::TotalManual
                ? ($fila->total_manual ?? '0')
                : bcmul($fila->cantidad ?? '0', $fila->precioUnitario() ?? '0', 2);

            if (bccomp($importe, self::IMPORTE_MAXIMO, 2) > 0) {
                throw ValidationException::withMessages(['cantidad' => 'El importe da un número demasiado grande.']);
            }
        }
    }
}
