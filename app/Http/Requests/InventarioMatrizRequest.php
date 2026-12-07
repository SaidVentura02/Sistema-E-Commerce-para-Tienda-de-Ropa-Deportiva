<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InventarioMatrizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->activo && in_array($this->user()->role?->nombre, ['Administrador', 'Operador', 'Bodeguero'], true);
    }

    public function rules(): array
    {
        return [
            'tienda_id' => ['required', 'integer', 'exists:tiendas,id'],
            'stock' => ['required', 'integer', 'min:0', 'max:999999'],
            'stock_esperado' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'motivo' => ['required', 'string', 'max:150'],
        ];
    }
}
