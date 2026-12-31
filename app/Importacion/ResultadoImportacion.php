<?php

namespace App\Importacion;

use App\Models\PreciarioVersion;

final readonly class ResultadoImportacion
{
    /** @param  list<string>  $bloqueos */
    public function __construct(
        public Comparacion $comparacion,
        public array $bloqueos,
        public ?PreciarioVersion $version = null,
    ) {}

    public function aplicada(): bool
    {
        return $this->version !== null;
    }
}
