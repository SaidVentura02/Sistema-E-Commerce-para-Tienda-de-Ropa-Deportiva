<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TiendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'departamento_id' => ['required', 'exists:departamentos,id'],
            'municipio_id' => ['required', Rule::exists('municipios', 'id')->where('departamento_id', $this->input('departamento_id'))],
            'nombre' => ['required', 'string', 'max:100', Rule::unique('tiendas', 'nombre')->ignore($this->route('tienda'))],
            'razon_social' => ['nullable', 'string', 'max:150'],
            'rtn' => ['required', 'regex:/^[0-9]{14}$/', Rule::unique('tiendas', 'rtn')->ignore($this->route('tienda'))],
            'codigo_establecimiento' => ['required', 'regex:/^[0-9]{3}$/'],
            'direccion' => ['required', 'string', 'max:1000'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'correo' => ['nullable', 'email', 'max:150'],
        ];
    }
}