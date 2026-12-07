<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompraPagoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cuenta_bancaria_id' => ['required', 'integer', 'exists:cuentas_bancarias,id'],
            'metodo_pago_id' => ['required', 'integer', 'exists:metodos_pago,id'],
            'referencia' => ['nullable', 'string', 'max:100'],
            'tarjeta' => ['nullable', 'string', 'in:SIM-VISA,SIM-MASTERCARD,SIM-AMEX'],
        ];
    }

    public function messages(): array
    {
        return [
            'cuenta_bancaria_id.required' => 'Selecciona una cuenta bancaria.',
            'cuenta_bancaria_id.exists' => 'La cuenta bancaria no existe.',
            'metodo_pago_id.required' => 'Selecciona un método de pago.',
            'metodo_pago_id.exists' => 'El método de pago no existe.',
            'tarjeta.in' => 'Selecciona una tarjeta simulada válida.',
        ];
    }
}
