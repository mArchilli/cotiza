<?php

namespace App\Importacion;

final readonly class OpcionesImportacion
{
    /** @param  ?Decisiones  $decisiones  si es null se arman a partir de actualizarCatalogo y aplicarSugerencias */
    public function __construct(
        public bool $vigente = false,
        public bool $actualizarCatalogo = false,
        public bool $aplicarSugerencias = false,
        public ?string $mesBase = null,
        public ?string $nombreArchivo = null,
        public ?int $usuarioId = null,
        public ?Decisiones $decisiones = null,
    ) {}
}
