<?php

namespace App\Importacion;

use App\Models\PreciarioVersion;

final readonly class Comparacion
{
    /**
     * @param  list<ItemParseado>  $items  los del archivo, ya con los códigos sugeridos si se aplicaron
     * @param  list<RubroParseado>  $rubrosNuevos
     * @param  list<ItemParseado>  $itemsNuevos
     * @param  list<array{codigo: string, designacion: string}>  $faltantes  están en el catálogo y no en el archivo
     * @param  list<array{codigo: string, anterior: string, nuevo: string, porcentaje: ?string}>  $cambiosPrecio
     * @param  list<array{codigo: string, campo: string, anterior: string, nuevo: string}>  $cambios  de designación (solo de forma), unidad, tipo o nombre de rubro
     * @param  list<Conflicto>  $conflictos
     * @param  array<string, list<int>>  $repetidos  código => filas
     */
    public function __construct(
        public array $items,
        public array $rubrosNuevos,
        public array $itemsNuevos,
        public array $faltantes,
        public array $cambiosPrecio,
        public array $cambios,
        public array $conflictos,
        public array $repetidos,
        public ?PreciarioVersion $versionVigente,
    ) {}

    /** @return list<Conflicto> */
    public function conflictosSinResolver(): array
    {
        return array_values(array_filter($this->conflictos, fn (Conflicto $conflicto) => ! $conflicto->resuelto));
    }

    /** @return list<string> por qué no se puede aplicar; vacío si se puede */
    public function bloqueos(): array
    {
        $bloqueos = [];

        foreach ($this->repetidos as $codigo => $filas) {
            $bloqueos[] = "El código {$codigo} está repetido (filas ".implode(', ', $filas).').';
        }

        foreach ($this->conflictosSinResolver() as $c) {
            $bloqueos[] = "Conflicto en {$c->codigo} (fila {$c->fila}): en el catálogo es \"{$c->designacionCatalogo}\" y en el archivo \"{$c->designacionArchivo}\"."
                .($c->sugerido
                    ? " Parece ser el {$c->sugerido}: se resuelve con --aplicar-sugerencias."
                    : ' Si el texto nuevo es correcto, se acepta con --actualizar-catalogo.');
        }

        return $bloqueos;
    }
}
