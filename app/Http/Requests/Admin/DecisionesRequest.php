<?php

namespace App\Http\Requests\Admin;

use App\Importacion\Decisiones;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecisionesRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'conflictos' => ['present', 'array'],
            'conflictos.*' => [Rule::in(Decisiones::DE_CONFLICTO)],
            'cambios' => ['present', 'array'],
            'cambios.*' => ['boolean'],
            'rubros' => ['present', 'array'],
            'rubros.*' => ['boolean'],
            'repetidos' => ['present', 'array'],
            'repetidos.*.fila' => ['required', 'integer'],
            'repetidos.*.otras' => ['sometimes', 'array'],
            'repetidos.*.otras.*' => [Rule::in(Decisiones::DE_REPETIDO)],
        ];
    }
}
