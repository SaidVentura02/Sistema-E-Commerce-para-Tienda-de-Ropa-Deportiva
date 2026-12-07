<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TallaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => [
                'required',
                'string',
                'max:30',
                Rule::unique('tallas', 'nombre')
                    ->where('tipo', $this->input('tipo'))
                    ->ignore($this->route('talla')),
            ],
            'tipo' => ['required', Rule::in(['Ropa', 'Calzado', 'Accesorios'])],
            'orden' => ['required', 'integer', 'min:0', 'max:32767'],
            'stock_minimo' => ['required', 'integer', 'min:0', 'max:2147483647'],
        ];
    }
}