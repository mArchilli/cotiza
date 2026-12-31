<?php

namespace App\Importacion;

/** Celda que no se puede leer: error de Excel o fórmula sin valor guardado. */
final readonly class ErrorCelda
{
    public function __construct(public string $motivo) {}
}
