<?php

namespace App\Support;

/**
 * Números escritos a mano: "1.234,56", "1234,56" o "1234.56". Las mismas reglas
 * que parseNumeroAR() en resources/js/lib/formato.js.
 */
class NumeroAR
{
    /** Devuelve el número con punto decimal, o null si no se entiende. */
    public static function parsear(string $texto): ?string
    {
        $texto = preg_replace('/[\s\x{00A0}$]+/u', '', $texto) ?? '';
        $signo = str_starts_with($texto, '-') ? '-' : '';
        $texto = substr($texto, strlen($signo));

        if (str_contains($texto, ',')) {
            // Con coma decimal, los puntos solo pueden separar miles.
            if (! preg_match('/^((\d+|\d{1,3}(\.\d{3})+),\d*|,\d+)$/D', $texto)) {
                return null;
            }

            $texto = str_replace(['.', ','], ['', '.'], $texto);
        } elseif (preg_match('/^[1-9]\d{0,2}(\.\d{3})+$/D', $texto)) {
            // "1.500" es mil quinientos; "0.125" y "12.5" llevan punto decimal.
            $texto = str_replace('.', '', $texto);
        } elseif (! preg_match('/^(\d+(\.\d*)?|\.\d+)$/D', $texto)) {
            return null;
        }

        if (str_starts_with($texto, '.')) {
            $texto = "0{$texto}";
        }

        return $signo.rtrim($texto, '.');
    }
}
