<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CatalogoListadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => 'nullable|string|max:100',
            'marca' => 'nullable|string|max:100',
            'categoria' => 'nullable|string|max:100',
            'disciplina' => 'nullable|string|max:100',
            'genero' => 'nullable|in:Hombre,Mujer,Unisex',
            'precio_min' => 'nullable|numeric|min:0',
            'precio_max' => 'nullable|numeric|min:0',
            'ofertas' => 'nullable|boolean',
            'orden' => 'nullable|in:recientes,precio_asc,precio_desc,nombre',
            'page' => 'nullable|integer|min:1',
            'talla_id' => 'nullable|integer|min:1',
        ];
    }
}
