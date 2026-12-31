<?php

namespace App\Importacion;

/** Convierte lo que venga en una celda a un string decimal, sin hacer cuentas en float. */
class Decimal
{
    /** Redondea "hacia arriba desde el medio" (alejándose del cero). */
    public static function redondear(string $numero, int $decimales = 4): string
    {
        $medio = '0.'.str_repeat('0', $decimales).'5';

        return str_starts_with($numero, '-')
            ? bcsub($numero, $medio, $decimales)
            : bcadd($numero, $medio, $decimales);
    }

    /** Null si el valor no es un número. */
    public static function desde(string|int|float $valor, bool $puntoDeMiles = true): ?string
    {
        if (is_int($valor)) {
            return (string) $valor;
        }

        if (is_float($valor)) {
            // La representación más corta del número, la misma que muestra Excel.
            $texto = json_encode($valor);

            return stripos($texto, 'e') === false ? $texto : number_format($valor, 10, '.', '');
        }

        $texto = preg_replace('/[\s\x{00A0}$]+/u', '', $valor);

        if (! preg_match('/^-?\d[\d.,]*$/', $texto)) {
            return null;
        }

        $puntos = substr_count($texto, '.');
        $comas = substr_count($texto, ',');

        if ($puntos && $comas) {
            // El separador decimal es el que aparece último.
            $texto = strrpos($texto, ',') > strrpos($texto, '.')
                ? str_replace(['.', ','], ['', '.'], $texto)
                : str_replace(',', '', $texto);
        } elseif ($comas) {
            $texto = str_replace(',', $comas > 1 ? '' : '.', $texto);
        } elseif ($puntos > 1 || ($puntoDeMiles && preg_match('/^-?[1-9]\d{0,2}\.\d{3}$/', $texto))) {
            $texto = str_replace('.', '', $texto);
        }

        return is_numeric($texto) ? $texto : null;
    }
}
