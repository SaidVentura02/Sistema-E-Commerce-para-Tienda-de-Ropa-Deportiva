<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApartadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->activo && $this->user()->role?->nombre === 'Cliente';
    }

    public function rules(): array
    {
        return ['variante_id' => ['required', 'integer', 'min:1'], 'cantidad' => ['required', 'integer', 'min:1', 'max:9999']];
    }
}
