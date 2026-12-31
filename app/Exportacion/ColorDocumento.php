<?php

namespace App\Exportacion;

/**
 * El color que cada usuario elige para sus presupuestos. Es un dato, no parte del
 * diseño: viaja con el documento a la pantalla (como variable CSS), al PDF y al Excel.
 * Las mismas cuentas están en resources/js/lib/contraste.js, para la vista previa.
 */
class ColorDocumento
{
    public const FORMATO = '/^#[0-9A-F]{6}$/i';

    /** Mínimo de WCAG para texto normal. */
    public const CONTRASTE_MINIMO = 4.5;

    /** Cuánto del color queda en el fondo de las filas de rubro. */
    private const SUAVE = 0.12;

    /**
     * @return array{principal: string, letra: string, suave: string}
     */
    public static function para(?string $color): array
    {
        $paleta = Paleta::colores();
        $principal = $color ?: $paleta['marca'];

        return [
            'principal' => $principal,
            'letra' => self::letra($principal) ?? $paleta['blanco'],
            // Con el color por defecto, el fondo de rubro de la paleta.
            'suave' => $color ? self::aclarar($color, $paleta['blanco']) : $paleta['fondoRubro'],
        ];
    }

    /** Blanco u oscuro, el que mejor se lea sobre el color; null si ninguno alcanza. */
    public static function letra(string $color): ?string
    {
        $paleta = Paleta::colores();
        $blanco = self::contraste($color, $paleta['blanco']);
        $oscuro = self::contraste($color, $paleta['texto']);

        if (max($blanco, $oscuro) < self::CONTRASTE_MINIMO) {
            return null;
        }

        return $blanco >= $oscuro ? $paleta['blanco'] : $paleta['texto'];
    }

    /** Relación de contraste de WCAG, de 1 a 21. */
    public static function contraste(string $uno, string $otro): float
    {
        $a = self::luminancia($uno);
        $b = self::luminancia($otro);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    private static function luminancia(string $color): float
    {
        [$r, $g, $b] = array_map(function (int $canal) {
            $c = $canal / 255;

            return $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, self::canales($color));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /** @return array{int, int, int} */
    private static function canales(string $color): array
    {
        return array_map('hexdec', str_split(ltrim($color, '#'), 2));
    }

    private static function aclarar(string $color, string $blanco): string
    {
        $mezcla = array_map(
            fn (int $c, int $b) => (int) round($c * self::SUAVE + $b * (1 - self::SUAVE)),
            self::canales($color),
            self::canales($blanco),
        );

        return sprintf('#%02X%02X%02X', ...$mezcla);
    }
}
