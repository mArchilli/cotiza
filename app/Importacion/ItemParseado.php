<?php

namespace App\Importacion;

use App\Enums\TipoItem;

final readonly class ItemParseado
{
    /** @param  ?string  $precio  decimal con 4 decimales; null si no tiene. */
    public function __construct(
        public string $codigo,
        public int $rubro,
        public TipoItem $tipo,
        public string $designacion,
        public ?string $unidad,
        public ?string $subgrupo,
        public ?string $precio,
        public int $orden,
        public int $fila,
    ) {}

    public function conCodigo(string $codigo): self
    {
        return new self($codigo, $this->rubro, $this->tipo, $this->designacion, $this->unidad, $this->subgrupo, $this->precio, $this->orden, $this->fila);
    }
}
