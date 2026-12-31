<?php

namespace App\Presupuestos;

use App\Models\Item;
use App\Models\Presupuesto;
use App\Models\PresupuestoItem;

/** Lo que la ficha muestra: la misma forma para la página y para las respuestas JSON. */
class FichaPresupuesto
{
    /** @return array{totales: array<string, mixed>, rubros: list<array<string, mixed>>} */
    public function armar(Presupuesto $presupuesto): array
    {
        $items = $presupuesto->items()->with('rubro')->get();

        // Rubros por número y "Otros" al final. Adentro, por código; los libres, después.
        $rubros = $items
            ->groupBy(fn (PresupuestoItem $item) => $item->rubro_id ?? 0)
            ->sortBy(fn ($grupo) => $grupo->first()->rubro?->numero ?? PHP_INT_MAX)
            ->map(fn ($grupo) => [
                'id' => $grupo->first()->rubro_id ?? 0,
                'numero' => $grupo->first()->rubro?->numero,
                'nombre' => $grupo->first()->rubro?->nombre ?? 'Otros',
                'subtotal' => $grupo->reduce(fn (string $suma, PresupuestoItem $i) => bcadd($suma, $i->importe_final, 2), '0.00'),
                'items' => $grupo
                    ->sortBy(fn (PresupuestoItem $i) => [
                        $i->codigo === null ? 1 : 0,
                        $i->codigo === null ? '' : Item::claveOrden($i->codigo),
                        $i->orden,
                        $i->id,
                    ])
                    ->map($this->fila(...))
                    ->values(),
            ])->values()->all();

        return [
            'totales' => [
                'subtotal' => $presupuesto->subtotal,
                'total' => $presupuesto->total,
                'diferencia' => bcsub($presupuesto->total, $presupuesto->subtotal, 2),
                'ajusteTipo' => $presupuesto->ajuste_tipo?->value,
                'ajusteValor' => $presupuesto->ajuste_valor,
            ],
            'rubros' => $rubros,
        ];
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
            'importeBase' => $item->importe_base,
            'importe' => $item->importe_final,
        ];
    }
}
