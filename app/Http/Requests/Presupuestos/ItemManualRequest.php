<?php

namespace App\Http\Requests\Presupuestos;

use App\Enums\ModoPrecio;
use App\Rules\Numero;
use App\Support\NormalizadorUnidad;
use App\Support\NumeroAR;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Un ítem cargado a mano. Al editar solo viaja lo que cambió. */
class ItemManualRequest extends FormRequest
{
    private const NUMEROS = ['cantidad', 'precio_unitario_manual', 'total_manual'];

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

        // Sin decirlo, el precio es el total del ítem.
        if ($this->isMethod('post') && ! $this->filled('modo_precio')) {
            $datos['modo_precio'] = ModoPrecio::TotalManual->value;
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

        // Al crear va solo el precio de la forma elegida.
        $precio = fn (ModoPrecio $modo) => $this->isMethod('post') && $this->input('modo_precio') !== $modo->value
            ? ['exclude']
            : $falta;

        return [
            'modo_precio' => ['sometimes', Rule::in([ModoPrecio::UnitarioManual->value, ModoPrecio::TotalManual->value])],
            'precio_unitario_manual' => [...$precio(ModoPrecio::UnitarioManual), new Numero(4, 12)],
            'designacion' => [...$falta, 'string', 'max:1000'],
            'unidad' => [...$falta, 'string', 'max:20'],
            'cantidad' => [...$falta, new Numero(4, 9), $mayorQueCero],
            'total_manual' => [...$precio(ModoPrecio::TotalManual), new Numero(2, 13)],
        ];
    }

    public function messages(): array
    {
        return [
            'designacion.required' => 'Falta el nombre del ítem.',
            'unidad.required' => 'Falta la unidad. Por ejemplo: m2, u o gl.',
            'cantidad.required' => 'Falta la cantidad.',
            'modo_precio.in' => 'Elegí si es precio por unidad o precio total del ítem.',
            'precio_unitario_manual.required' => 'Falta el precio por unidad.',
            'total_manual.required' => 'Falta el precio total del ítem.',
        ];
    }

    public function attributes(): array
    {
        return [
            'designacion' => 'nombre del ítem',
            'precio_unitario_manual' => 'precio por unidad',
            'total_manual' => 'precio total',
            'modo_precio' => 'forma de poner el precio',
        ];
    }
}
