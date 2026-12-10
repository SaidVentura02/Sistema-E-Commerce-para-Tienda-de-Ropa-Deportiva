<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProductoImagenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'imagen' => [
                'bail', 'required', 'file', 'image', 'extensions:jpg,jpeg,png,webp',
                'mimes:jpg,jpeg,png,webp', 'max:4096',
                function ($atributo, $archivo, $fail) {
                    $tipos = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                        'png' => 'image/png', 'webp' => 'image/webp'];
                    $extension = strtolower($archivo->getClientOriginalExtension());
                    if (($tipos[$extension] ?? null) !== $archivo->getMimeType()) {
                        $fail('La extensión no corresponde al contenido real de la imagen.');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'imagen.required' => 'Seleccione una imagen.',
            'imagen.image' => 'El archivo seleccionado debe ser una imagen válida.',
            'imagen.extensions' => 'La extensión debe ser JPG, JPEG, PNG o WebP.',
            'imagen.mimes' => 'Solo se permiten imágenes JPG, JPEG, PNG y WebP.',
            'imagen.max' => 'La imagen no puede superar los 4 MB.',
        ];
    }
}
