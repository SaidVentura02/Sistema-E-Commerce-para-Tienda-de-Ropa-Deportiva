<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompraTransferenciaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cuenta_bancaria_id' => ['required', 'integer', 'exists:cuentas_bancarias,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'cuenta_bancaria_id.required' => 'Selecciona una cuenta bancaria.',
            'cuenta_bancaria_id.exists' => 'La cuenta bancaria no existe.',
        ];
    }
}
