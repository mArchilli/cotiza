<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Un número ya pasado por NumeroAR: no negativo y con un máximo de decimales. */
class Numero implements ValidationRule
{
    public function __construct(private int $decimales, private int $enteros) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^-?\d+(\.\d+)?$/D', $value)) {
            $fail('Escribí un número válido en :attribute, por ejemplo 1.234,56.');

            return;
        }

        if (str_starts_with($value, '-')) {
            $fail('El campo :attribute no puede ser negativo.');

            return;
        }

        [$entero, $decimal] = explode('.', "{$value}.");

        if (strlen(rtrim($decimal, '0')) > $this->decimales) {
            $fail("El campo :attribute admite hasta {$this->decimales} decimales.");
        } elseif (strlen(ltrim($entero, '0')) > $this->enteros) {
            $fail('El número en :attribute es demasiado grande.');
        }
    }
}
