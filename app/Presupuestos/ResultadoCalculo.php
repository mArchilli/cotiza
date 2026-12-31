<?php

namespace App\Presupuestos;

final readonly class ResultadoCalculo
{
    /**
     * @param  array<int|string, string>  $importesBase  con las mismas claves que las líneas
     * @param  array<int|string, string>  $importesFinales
     */
    public function __construct(
        public array $importesBase,
        public array $importesFinales,
        public string $subtotal,
        public string $totalObra,
        public string $honorarios,
        public string $total,
    ) {}
}
