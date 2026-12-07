<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProveedorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150', Rule::unique('proveedores', 'nombre')->ignore($this->route('proveedor'))],
            'rtn' => ['required', 'regex:/^[0-9]{14}$/', Rule::unique('proveedores', 'rtn')->ignore($this->route('proveedor'))],
            'departamento_id' => ['required', 'exists:departamentos,id'],
            'municipio_id' => ['required', Rule::exists('municipios', 'id')->where('departamento_id', $this->input('departamento_id'))],
            'telefono' => ['nullable', 'string', 'max:20'],
            'correo' => ['nullable', 'email', 'max:150'],
            'direccion' => ['nullable', 'string', 'max:255'],
        ];
    }
}