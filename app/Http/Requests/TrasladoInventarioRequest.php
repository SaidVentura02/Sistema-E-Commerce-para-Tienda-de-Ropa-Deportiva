<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrasladoInventarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tienda_origen_id' => ['required', 'integer', Rule::exists('tiendas', 'id')->where('activa', true)],
            'tienda_destino_id' => ['required', 'integer', 'different:tienda_origen_id', Rule::exists('tiendas', 'id')->where('activa', true)],
            'cantidad' => ['required', 'integer', 'min:1', 'max:999999'],
            'motivo' => ['required', 'string', 'max:150'],
            'stock_origen_esperado' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'stock_destino_esperado' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ];
    }
}
