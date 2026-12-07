<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApiProductosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tienda_id' => ['required', 'integer', 'exists:tiendas,id'],
            'marca_id' => ['nullable', 'integer', 'exists:marcas,id'],
            'categoria_id' => ['nullable', 'integer', 'exists:categorias,id'],
            'disciplina_id' => ['nullable', 'integer', 'exists:disciplinas,id'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
