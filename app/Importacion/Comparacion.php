<?php

namespace App\Importacion;

use App\Models\PreciarioVersion;

final readonly class Comparacion
{
    /**
     * @param  list<ItemParseado>  $items  lo que se cargaría: sin las filas omitidas y con los códigos ya reasignados
     * @param  list<RubroParseado>  $rubrosNuevos
     * @param  list<ItemParseado>  $itemsNuevos
     * @param  list<array{codigo: string, designacion: string}>  $faltantes  están en el catálogo y no en el archivo
     * @param  list<array{codigo: string, anterior: string, nuevo: string, porcentaje: ?string}>  $cambiosPrecio
     * @param  list<array{fila: int, codigo: string, campo: string, anterior: string, nuevo: string}>  $cambios  de designación (solo de forma), unidad, tipo o nombre de rubro
     * @param  list<Conflicto>  $conflictos
     * @param  array<string, list<int>>  $repetidos  los que siguen sin resolver: código => filas
     * @param  list<array{codigo: string, resuelto: bool, filas: list<array{fila: int, designacion: string, precio: ?string, sugerido: ?string}>}>  $gruposRepetidos
     * @param  array<int, bool>  $actualizar  filas cuyos datos pisan los del catálogo
     * @param  array<int, bool>  $actualizarRubros  números de rubro a renombrar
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
        public array $gruposRepetidos,
        public array $actualizar,
        public array $actualizarRubros,
        public ?PreciarioVersion $versionVigente,
    ) {}

    /** @return list<Conflicto> */
    public function conflictosSinResolver(): array
    {
        return array_values(array_filter($this->conflictos, fn (Conflicto $conflicto) => ! $conflicto->resuelto));
    }

    /** @return list<string> por qué no se puede aplicar; vacío si se puede (texto para la consola) */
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
