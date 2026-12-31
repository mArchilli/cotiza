<?php

namespace App\Http\Requests;

use App\Enums\ModoPresupuesto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PresupuestoRequest extends FormRequest
{
    public function rules(): array
    {
        $reglas = [
            'escuela' => ['required', 'string', 'max:255'],
            'localidad' => ['required', 'string', 'max:255'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'direccion_establecimiento' => ['nullable', 'string', 'max:255'],
            'plazo_obra' => ['nullable', 'string', 'max:100'],
        ];

        // El modo y el preciario se eligen al crear; al editar no se cambian.
        if ($this->routeIs('presupuestos.store')) {
            $reglas['modo'] = ['sometimes', Rule::enum(ModoPresupuesto::class)];
            $reglas['preciario_id'] = ['exclude_if:modo,manual', 'required', 'integer', 'exists:preciarios,id'];
        }

        return $reglas;
    }

    public function attributes(): array
    {
        return [
            'preciario_id' => 'preciario',
            'direccion_establecimiento' => 'dirección del establecimiento',
            'plazo_obra' => 'plazo de obra',
        ];
    }
}
