<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompraAnularRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.required' => 'Debes indicar el motivo de anulación.',
            'motivo.max' => 'El motivo no puede superar los 1000 caracteres.',
        ];
    }
}
