<?php

namespace App\Http\Requests\Presupuestos;

use App\Rules\Numero;
use App\Support\NormalizadorUnidad;
use App\Support\NumeroAR;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/** Un ítem cargado a mano. Al editar solo viaja lo que cambió. */
class ItemManualRequest extends FormRequest
{
    private const NUMEROS = ['cantidad', 'total_manual'];

    protected function prepareForValidation(): void
    {
        $datos = [];

        foreach (self::NUMEROS as $campo) {
            $valor = $this->input($campo);

            // Lo que no se entiende queda como está, para que la regla lo rechace.
            if (is_string($valor) && trim($valor) !== '') {
                $datos[$campo] = NumeroAR::parsear($valor) ?? $valor;
            }
        }

        if (is_string($this->input('unidad'))) {
            $datos['unidad'] = NormalizadorUnidad::normalizar($this->input('unidad'));
        }

        $this->merge($datos);
    }

    public function rules(): array
    {
        // Al crear van los cuatro; al editar, los que vengan, pero nunca vacíos.
        $falta = $this->isMethod('patch') ? ['bail', 'sometimes', 'required'] : ['bail', 'required'];

        $mayorQueCero = function (string $campo, mixed $valor, Closure $fallar) {
            if (bccomp($valor, '0', 4) <= 0) {
                $fallar('La cantidad tiene que ser mayor que 0.');
            }
        };

        return [
            'designacion' => [...$falta, 'string', 'max:1000'],
            'unidad' => [...$falta, 'string', 'max:20'],
            'cantidad' => [...$falta, new Numero(4, 9), $mayorQueCero],
            'total_manual' => [...$falta, new Numero(2, 13)],
        ];
    }

    public function messages(): array
    {
        return [
            'designacion.required' => 'Falta el nombre del ítem.',
            'unidad.required' => 'Falta la unidad. Por ejemplo: m2, u o gl.',
            'cantidad.required' => 'Falta la cantidad.',
            'total_manual.required' => 'Falta el precio final del ítem.',
        ];
    }

    public function attributes(): array
    {
        return ['designacion' => 'nombre del ítem', 'total_manual' => 'precio final'];
    }
}
