<?php

namespace App\Http\Requests\Admin;

use App\Rules\ColorLegible;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContratistaRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('color_pdf'))) {
            $this->merge(['color_pdf' => Str::upper($this->input('color_pdf'))]);
        }

        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /** Solo estos campos se guardan: rol y activo no se aceptan desde el formulario. */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('contratista'))],
            'empresa' => ['nullable', 'string', 'max:255'],
            'color_pdf' => ['nullable', new ColorLegible],
            'telefono' => ['nullable', 'string', 'max:50'],
            'notas_internas' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return ['email.unique' => 'Ya hay una cuenta con ese correo.'];
    }

    public function attributes(): array
    {
        return ['name' => 'nombre', 'email' => 'correo', 'empresa' => 'nombre de la empresa', 'telefono' => 'teléfono', 'notas_internas' => 'notas internas'];
    }
}
