<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Cómo se escriben importes, cantidades y fechas. Las mismas reglas que
 * resources/js/lib/formato.js, sin pasar los números por float.
 */
class Formato
{
    private const MESES = [
        'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio',
        'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
    ];

    /** "1234567.5" → "$ 1.234.567,50" */
    public static function pesos(string $valor): string
    {
        return '$ '.self::numero($valor);
    }

    /** Redondeado (la mitad hacia afuera) y con punto de miles. */
    public static function numero(string $valor, int $decimales = 2): string
    {
        $negativo = str_starts_with($valor, '-');
        $medio = '0.'.str_repeat('0', $decimales).'5';
        $absoluto = bcadd(ltrim($valor, '-'), $medio, $decimales);
        [$entero, $resto] = array_pad(explode('.', $absoluto), 2, '');
        $entero = strrev(implode('.', str_split(strrev($entero), 3)));

        return ($negativo ? '-' : '').$entero.($resto === '' ? '' : ','.$resto);
    }

    /** Hasta 4 decimales, sin ceros de más: "2.0000" → "2". */
    public static function cantidad(string $valor): string
    {
        $texto = self::numero($valor, 4);

        return rtrim(rtrim($texto, '0'), ',');
    }

    /** "2026-10-05" → "05/10/2026" */
    public static function dia(string $fecha): string
    {
        return CarbonImmutable::parse($fecha)->format('d/m/Y');
    }

    /** "2026-09-01" → "septiembre 2026" */
    public static function mes(string $fecha): string
    {
        $fecha = CarbonImmutable::parse($fecha);

        return self::MESES[$fecha->month - 1].' '.$fecha->year;
    }
}
