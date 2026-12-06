<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DisciplinaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:100', Rule::unique('disciplinas', 'nombre')->ignore($this->route('disciplina'))],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ];
    }
}