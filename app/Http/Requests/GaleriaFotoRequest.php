<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GaleriaFotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->activo && $this->user()->role?->nombre === 'Administrador';
    }
    public function rules(): array
    {
        return ['fotos' => ['required','array','min:1','max:4'],
            'fotos.*' => ['required','file','image','extensions:jpg,jpeg,png,webp','mimetypes:image/jpeg,image/png,image/webp','max:2048']];
    }
}
