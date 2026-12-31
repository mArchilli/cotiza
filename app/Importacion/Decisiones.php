<?php

namespace App\Importacion;

/**
 * Lo que decide quien carga, fila por fila. El catálogo es compartido entre
 * preciarios: nada de lo existente se toca sin una decisión explícita.
 */
final class Decisiones
{
    public const SUGERIDO = 'sugerido';

    public const ACTUALIZAR = 'actualizar';

    public const MANTENER = 'mantener';

    public const OMITIR = 'omitir';

    public const DE_CONFLICTO = [self::SUGERIDO, self::ACTUALIZAR, self::MANTENER, self::OMITIR];

    public const DE_REPETIDO = [self::SUGERIDO, self::OMITIR];

    /**
     * @param  array<int, string>  $conflictos  fila => una de DE_CONFLICTO
     * @param  array<int, bool>  $cambios  fila => actualizar texto, unidad y tipo en el catálogo
     * @param  array<int, bool>  $rubros  número de rubro => actualizar su nombre
     * @param  array<string, array{fila: int, otras?: array<int, string>}>  $repetidos  código => fila que se lo queda y qué hacer con las otras
     */
    public function __construct(
        public array $conflictos = [],
        public array $cambios = [],
        public array $rubros = [],
        public array $repetidos = [],
    ) {}

    public static function desdeArray(?array $datos): self
    {
        return new self(
            $datos['conflictos'] ?? [],
            array_filter($datos['cambios'] ?? []),
            array_filter($datos['rubros'] ?? []),
            $datos['repetidos'] ?? [],
        );
    }

    public function aArray(): array
    {
        return get_object_vars($this);
    }
}
