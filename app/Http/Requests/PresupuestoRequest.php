<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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

        // El preciario se elige al crear; al editar no se cambia.
        if ($this->routeIs('presupuestos.store')) {
            $reglas['preciario_id'] = ['required', 'integer', 'exists:preciarios,id'];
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
