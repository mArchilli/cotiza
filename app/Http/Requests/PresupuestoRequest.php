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
        ];
    }
}
