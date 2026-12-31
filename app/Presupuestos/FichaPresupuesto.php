<?php

namespace App\Presupuestos;

use App\Models\Item;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;
use Illuminate\Support\Collection;

/** Lo que la ficha muestra: la misma forma para la página y para las respuestas JSON. */
class FichaPresupuesto
{
    /** @return array{totales: array<string, mixed>, rubros: list<array<string, mixed>>} */
    public function armar(Presupuesto $presupuesto): array
    {
        $items = $presupuesto->items()->with('rubro')->get();

        $rubros = $this->enOrden($items)
            ->groupBy(fn (PresupuestoItem $item) => $item->rubro_id ?? 0)
            ->map(fn ($grupo) => [
                'id' => $grupo->first()->rubro_id ?? 0,
                'numero' => $grupo->first()->rubro?->numero,
                'nombre' => $grupo->first()->rubro?->nombre ?? 'Otros',
                'subtotal' => $grupo->reduce(fn (string $suma, PresupuestoItem $i) => bcadd($suma, $i->importe_final, 2), '0.00'),
                'items' => $grupo->map($this->fila(...))->values(),
            ])->values()->all();

        return [
            'totales' => [
                'subtotal' => $presupuesto->subtotal,
                'totalObra' => $presupuesto->total_obra,
                'honorarios' => $presupuesto->honorarios_importe,
                'total' => $presupuesto->total,
                // Lo que movió el ajuste: los honorarios no cuentan.
                'diferencia' => bcsub($presupuesto->total_obra, $presupuesto->subtotal, 2),
                'ajusteTipo' => $presupuesto->ajuste_tipo?->value,
                'ajusteValor' => $presupuesto->ajuste_valor,
            ],
            'rubros' => $rubros,
        ];
    }

    /**
     * Rubros por número y "Otros" al final. Adentro, por código; los libres, después.
     *
     * @param  Collection<int, PresupuestoItem>  $items  con el rubro cargado
     * @return Collection<int, PresupuestoItem>
     */
    public function enOrden(Collection $items): Collection
    {
        return $items->sortBy(fn (PresupuestoItem $i) => [
            $i->rubro?->numero ?? PHP_INT_MAX,
            $i->codigo === null ? 1 : 0,
            $i->codigo === null ? '' : Item::claveOrden($i->codigo),
            $i->orden,
            $i->id,
        ])->values();
    }

    /** Importe / cantidad a 2 decimales (la mitad hacia arriba); null sin cantidad. */
    public static function porUnidad(?string $importe, ?string $cantidad): ?string
    {
        if ($importe === null || $cantidad === null || bccomp($cantidad, '0', 4) <= 0) {
            return null;
        }

        return bcadd(bcdiv($importe, $cantidad, 6), '0.005', 2);
    }

    private function fila(PresupuestoItem $item): array
    {
        return [
            'id' => $item->id,
            'codigo' => $item->codigo,
            'designacion' => $item->designacion,
            'unidad' => $item->unidad,
            'cantidad' => $item->cantidad,
            'modo' => $item->modo_precio->value,
            'precioPreciario' => $item->precio_unitario_preciario,
            'precioManual' => $item->precio_unitario_manual,
            'totalManual' => $item->total_manual,
            // Lo muestra el editor a mano: sale del precio final escrito, sin ajuste.
            'precioUnidad' => self::porUnidad($item->total_manual, $item->cantidad),
            'importeBase' => $item->importe_base,
            'importe' => $item->importe_final,
            'revisarPrecio' => $item->revisar_precio,
        ];
    }
}
