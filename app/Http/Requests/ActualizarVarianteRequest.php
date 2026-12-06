<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ActualizarVarianteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:60', Rule::unique('variantes_productos', 'sku')->ignore($this->route('variante'))],
            'codigo_barras' => ['nullable', 'string', 'max:80', Rule::unique('variantes_productos', 'codigo_barras')->ignore($this->route('variante'))],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.unique' => 'El SKU ya está registrado en otra variante.',
            'codigo_barras.unique' => 'El código de barras ya está registrado.',
        ];
    }
}
