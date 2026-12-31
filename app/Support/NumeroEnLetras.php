<?php

namespace App\Support;

/** Importes en letras, en español, para el documento del presupuesto. */
class NumeroEnLetras
{
    private const HASTA_29 = [
        'cero', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve',
        'diez', 'once', 'doce', 'trece', 'catorce', 'quince', 'dieciséis', 'diecisiete', 'dieciocho', 'diecinueve',
        'veinte', 'veintiuno', 'veintidós', 'veintitrés', 'veinticuatro', 'veinticinco', 'veintiséis',
        'veintisiete', 'veintiocho', 'veintinueve',
    ];

    private const DECENAS = [3 => 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];

    private const CENTENAS = [
        1 => 'ciento', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos',
        'seiscientos', 'setecientos', 'ochocientos', 'novecientos',
    ];

    // De mayor a menor: valor, nombre en singular y en plural.
    private const ESCALAS = [
        [1_000_000_000_000, 'un billón', 'billones'],
        [1_000_000, 'un millón', 'millones'],
        [1_000, 'mil', 'mil'],
    ];

    /**
     * pesos('1200000.50') → "Son pesos un millón doscientos mil con 50/100"
     *
     * @param  string  $importe  decimal con punto, sin signo y con hasta 2 decimales
     */
    public static function pesos(string $importe): string
    {
        [$entero, $centavos] = explode('.', bcadd($importe, '0', 2));

        return 'Son pesos '.self::entero((int) $entero)." con {$centavos}/100";
    }

    public static function entero(int $numero): string
    {
        foreach (self::ESCALAS as [$valor, $uno, $varios]) {
            if ($numero < $valor) {
                continue;
            }

            $cuantos = intdiv($numero, $valor);
            $resto = $numero % $valor;
            // "veintiún mil", "treinta y un millones".
            $texto = $cuantos === 1 ? $uno : self::apocopar(self::entero($cuantos)).' '.$varios;

            return $resto === 0 ? $texto : $texto.' '.self::entero($resto);
        }

        if ($numero >= 100) {
            if ($numero === 100) {
                return 'cien';
            }

            $resto = $numero % 100;
            $centena = self::CENTENAS[intdiv($numero, 100)];

            return $resto === 0 ? $centena : $centena.' '.self::entero($resto);
        }

        if ($numero < 30) {
            return self::HASTA_29[$numero];
        }

        $unidad = $numero % 10;
        $decena = self::DECENAS[intdiv($numero, 10)];

        return $unidad === 0 ? $decena : $decena.' y '.self::HASTA_29[$unidad];
    }

    /** "uno" delante de "mil" o "millones" se acorta. */
    private static function apocopar(string $texto): string
    {
        if (str_ends_with($texto, 'veintiuno')) {
            return substr($texto, 0, -strlen('veintiuno')).'veintiún';
        }

        return preg_replace('/uno$/', 'un', $texto);
    }
}
