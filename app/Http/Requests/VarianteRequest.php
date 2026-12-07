<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VarianteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'talla_id' => ['required', 'integer', 'exists:tallas,id'],
            'color_id' => ['required', 'integer', 'exists:colores,id', Rule::unique('variantes_productos')->where(fn($q) => $q->where('producto_id', $this->route('producto')->id)->where('talla_id', $this->input('talla_id')))],
            'sku' => ['required', 'string', 'max:60', 'unique:variantes_productos,sku'],
            'codigo_barras' => ['nullable', 'string', 'max:80', 'unique:variantes_productos,codigo_barras'],
        ];
    }

    public function messages(): array
    {
        return [
            'color_id.unique' => 'El producto ya tiene una variante con esta combinación de talla y color.',
            'sku.unique' => 'El SKU ya está registrado en otra variante.',
            'codigo_barras.unique' => 'El código de barras ya está registrado.',
            'talla_id.exists' => 'Seleccione una talla válida.',
            'color_id.exists' => 'Seleccione un color válido.',
        ];
    }
}
