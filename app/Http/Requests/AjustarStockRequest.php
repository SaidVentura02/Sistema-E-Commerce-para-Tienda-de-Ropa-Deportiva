<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AjustarStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tienda_id' => ['required', 'integer', Rule::exists('tiendas', 'id')->where('activa', true)],
            'stock_esperado' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'stock' => ['required', 'integer', 'min:0', 'max:999999'],
            'motivo' => ['required', 'string', 'max:150'],
        ];
    }
}
