<?php

namespace App\Presupuestos;

use App\Enums\ModoPrecio;
use App\Models\PresupuestoItem;

/** Lo que la calculadora necesita saber de un ítem. Los importes van como string. */
final readonly class LineaCalculo
{
    public function __construct(
        public ModoPrecio $modo = ModoPrecio::Preciario,
        public ?string $cantidad = null,
        public ?string $unitarioPreciario = null,
        public ?string $unitarioManual = null,
        public ?string $totalManual = null,
    ) {}

    public static function de(PresupuestoItem $item): self
    {
        return new self(
            $item->modo_precio,
            $item->cantidad,
            $item->precio_unitario_preciario,
            $item->precio_unitario_manual,
            $item->total_manual,
        );
    }
}
