<?php

namespace App\Importacion;

use App\Enums\TipoItem;

final readonly class ResultadoParseo
{
    /**
     * @param  ?string  $mesBase  'AAAA-MM-01'
     * @param  array<int, RubroParseado>  $rubros  indexados por número
     * @param  list<ItemParseado>  $items
     * @param  list<Aviso>  $avisos
     */
    public function __construct(
        public ?string $mesBase,
        public array $rubros,
        public array $items,
        public array $avisos,
    ) {}

    /** @return list<ItemParseado> */
    public function itemsDeTipo(TipoItem $tipo): array
    {
        return array_values(array_filter($this->items, fn (ItemParseado $item) => $item->tipo === $tipo));
    }

    /** @return list<string> */
    public function unidades(): array
    {
        return array_values(array_unique(array_filter(array_map(fn (ItemParseado $item) => $item->unidad, $this->items))));
    }

    /** @return list<Aviso> */
    public function avisosDeTipo(TipoAviso $tipo): array
    {
        return array_values(array_filter($this->avisos, fn (Aviso $aviso) => $aviso->tipo === $tipo));
    }
}
