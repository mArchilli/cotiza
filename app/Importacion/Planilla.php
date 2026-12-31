<?php

namespace App\Importacion;

final readonly class Planilla
{
    /**
     * @param  array<int, array<int, string|int|float|ErrorCelda>>  $filas  número de fila (desde 1) => [columna (desde 0) => valor]. Las celdas vacías no están.
     * @param  bool  $puntoDeMiles  cómo leer un texto ambiguo como "5.567": true = 5567.
     */
    public function __construct(public array $filas, public bool $puntoDeMiles = true) {}
}
