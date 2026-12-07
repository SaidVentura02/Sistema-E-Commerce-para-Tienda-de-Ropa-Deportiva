<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductoModelo3DRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'modelo_3d' => ['required', 'file', 'extensions:glb', 'max:20480'],
        ];
    }

    public function messages(): array
    {
        return [
            'modelo_3d.required' => 'Seleccione un modelo 3D.',
            'modelo_3d.file' => 'El archivo seleccionado no es válido.',
            'modelo_3d.extensions' => 'Solo se permiten modelos en formato GLB.',
            'modelo_3d.max' => 'El modelo 3D no puede superar los 20 MB.',
        ];
    }
}
