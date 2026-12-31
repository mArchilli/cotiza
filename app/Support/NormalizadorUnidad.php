<?php

namespace App\Support;

/**
 * Unifica las distintas formas en que las planillas escriben una unidad.
 * Unidades conocidas: m2, ml, m3, u, nº, gl, rollo, dia y mes. Una desconocida no
 * es un error: se devuelve normalizada.
 */
class NormalizadorUnidad
{
    public const CONOCIDAS = ['m2', 'ml', 'm3', 'u', 'nº', 'gl', 'rollo', 'dia', 'mes'];

    private const EQUIVALENCIAS = [
        'n°' => 'nº',
        'no' => 'nº',
        'n º' => 'nº',
        'n °' => 'nº',
        'm²' => 'm2',
        'm³' => 'm3',
        'día' => 'dia',
    ];

    public static function normalizar(?string $unidad): ?string
    {
        // Excel suele traer espacios duros, que trim() no recorta.
        $unidad = trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $unidad ?? ''));

        if ($unidad === '') {
            return null;
        }

        $unidad = mb_strtolower($unidad);

        return self::EQUIVALENCIAS[$unidad] ?? $unidad;
    }
}
