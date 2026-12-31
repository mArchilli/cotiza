<?php

namespace App\Importacion;

/** El código existe en el catálogo, pero con otra designación. */
final readonly class Conflicto
{
    public function __construct(
        public string $codigo,
        public int $fila,
        public string $designacionCatalogo,
        public string $designacionArchivo,
        public ?string $sugerido,
        public bool $resuelto,
        public ?string $decision = null,
    ) {}
}
