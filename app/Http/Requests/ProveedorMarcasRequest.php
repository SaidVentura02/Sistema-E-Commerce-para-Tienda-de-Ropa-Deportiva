<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProveedorMarcasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'marcas' => ['present', 'array'],
            'marcas.*' => ['required', 'integer', 'distinct', 'exists:marcas,id'],
        ];
    }
}