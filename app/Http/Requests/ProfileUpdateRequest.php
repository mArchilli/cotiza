<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\ColorLegible;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('color_pdf'))) {
            $this->merge(['color_pdf' => Str::upper($this->input('color_pdf'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // La empresa y el color de un contratista los carga el superadmin: si
        // los manda desde su perfil, no se validan y no se guardan.
        $propios = $this->user()->esSuperadmin()
            ? ['empresa' => ['nullable', 'string', 'max:255'], 'color_pdf' => ['nullable', new ColorLegible]]
            : [];

        return [
            ...$propios,
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];
    }
}
