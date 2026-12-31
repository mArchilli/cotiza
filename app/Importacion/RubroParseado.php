<?php

namespace App\Importacion;

final readonly class RubroParseado
{
    public function __construct(
        public int $numero,
        public string $nombre,
        public int $orden,
        public int $fila,
    ) {}
}
