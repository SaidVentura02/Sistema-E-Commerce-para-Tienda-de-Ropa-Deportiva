<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalidaInventarioRequest extends FormRequest
{
    public const DESTINOS = [
        'DANOS' => ['DESECHO', 'OTRO'],
        'PERDIDA' => ['DESCONOCIDO'],
        'DEVOLUCION_PROVEEDOR' => ['PROVEEDOR'],
        'DONACION' => ['PERSONA', 'ORGANIZACION'],
        'USO_INTERNO' => ['DEPARTAMENTO'],
        'OTROS' => ['OTRO'],
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tienda_id' => ['required', 'integer', Rule::exists('tiendas', 'id')->where('activa', true)],
            'cantidad' => ['required', 'integer', 'min:1', 'max:999999'],
            'motivo_salida' => ['required', Rule::in(array_keys(self::DESTINOS))],
            'stock_esperado' => ['required', 'integer', 'min:0', 'max:2147483647'],
            'destino' => ['required', 'string', 'max:150'],
            'destinatario' => ['nullable', 'string', 'max:150'],
            'motivo' => ['required', 'string', 'max:150'],
        ];
    }
}
