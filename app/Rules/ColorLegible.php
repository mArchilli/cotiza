<?php

namespace App\Rules;

use App\Exportacion\ColorDocumento;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ColorLegible implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match(ColorDocumento::FORMATO, $value)) {
            $fail('El color tiene que tener la forma #RRGGBB.');
        } elseif (ColorDocumento::letra($value) === null) {
            $fail('Con ese color el texto no se lee bien, ni en blanco ni en oscuro. Elegí uno más oscuro o más claro.');
        }
    }
}
