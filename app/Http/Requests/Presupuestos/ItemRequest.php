<?php

namespace App\Http\Requests\Presupuestos;

use App\Enums\ModoPrecio;
use App\Rules\Numero;
use App\Support\NormalizadorUnidad;
use App\Support\NumeroAR;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Edición de una fila y alta de un ítem libre. */
class ItemRequest extends FormRequest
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

        $this->merge($datos);
    }

    public function rules(): array
    {
        $libre = $this->routeIs('presupuestos.items.libre');
        $modos = $libre ? [ModoPrecio::UnitarioManual, ModoPrecio::TotalManual] : ModoPrecio::cases();

        $reglas = [
            'cantidad' => ['nullable', new Numero(4, 9)],
            'modo_precio' => ['required', Rule::enum(ModoPrecio::class)->only($modos)],
            'precio_unitario_manual' => ['nullable', new Numero(4, 12)],
            'total_manual' => ['nullable', new Numero(2, 13)],
        ];

        if ($libre) {
            $reglas['designacion'] = ['required', 'string', 'max:1000'];
            $reglas['unidad'] = ['nullable', 'string', 'max:20'];
            $reglas['rubro_id'] = ['nullable', 'integer', 'exists:rubros,id'];
            $reglas['precio_unitario_manual'][] = 'required_if:modo_precio,unitario_manual';
            $reglas['total_manual'][] = 'required_if:modo_precio,total_manual';
        }

        return $reglas;
    }

    public function messages(): array
    {
        return [
            'precio_unitario_manual.required_if' => 'Falta tu precio por unidad. Escribilo y probá de nuevo.',
            'total_manual.required_if' => 'Falta el precio total del ítem. Escribilo y probá de nuevo.',
        ];
    }

    public function attributes(): array
    {
        return [
            'designacion' => 'nombre',
            'precio_unitario_manual' => 'precio por unidad',
            'total_manual' => 'precio total',
            'rubro_id' => 'rubro',
            'modo_precio' => 'forma de poner el precio',
        ];
    }
}
