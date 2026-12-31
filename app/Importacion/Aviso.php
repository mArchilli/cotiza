<?php

namespace App\Importacion;

final readonly class Aviso
{
    /** @param  list<int>  $filas */
    public function __construct(
        public TipoAviso $tipo,
        public array $filas,
        public string $mensaje,
    ) {}
}
