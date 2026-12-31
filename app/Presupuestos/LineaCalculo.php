<?php

namespace App\Presupuestos;

use App\Enums\ModoPrecio;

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
}
