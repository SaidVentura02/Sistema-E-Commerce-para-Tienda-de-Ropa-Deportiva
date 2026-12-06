<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $producto = $this->route('producto');
        $marca = Rule::exists('marcas', 'id');
        $tienda = Rule::exists('tiendas', 'id');

        if (!$producto || (int) $this->input('marca_id') !== (int) $producto->marca_id) {
            $marca->where('activa', true);
        }

        if (!$producto || (int) $this->input('tienda_id') !== (int) $producto->tienda_id) {
            $tienda->where('activa', true);
        }

        return [
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'marca_id' => ['required', 'integer', $marca],
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            'disciplina_id' => ['required', 'integer', 'exists:disciplinas,id'],
            'tienda_id' => ['required', 'integer', $tienda],
            'genero' => ['required', Rule::in(['Hombre', 'Mujer', 'Unisex'])],
            'precio' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'precio_oferta' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'lt:precio'],
            'destacado' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'marca_id.exists' => 'Seleccione una marca válida y disponible.',
            'tienda_id.exists' => 'Seleccione una sucursal válida y disponible.',
            'genero.in' => 'Seleccione un género válido.',
            'precio_oferta.lt' => 'El precio de oferta debe ser menor que el precio normal.',
            'precio.min' => 'El precio debe ser mayor que cero.',
        ];
    }
}
