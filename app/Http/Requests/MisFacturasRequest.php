<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MisFacturasRequest extends FormRequest
{
    // Evita redirigir a la misma URL inválida cuando se filtra por GET.
    protected $redirectRoute = 'facturas.cliente.index';

    public function authorize(): bool
    {
        $usuario = $this->user();

        return $usuario !== null && (bool) $usuario->activo && $usuario->role?->nombre === 'Cliente';
    }

    public function rules(): array
    {
        $hasta = ['nullable', 'date_format:Y-m-d'];
        if ($this->filled('desde')) {
            $hasta[] = 'after_or_equal:desde';
        }

        return [
            'correlativo' => ['nullable', 'string', 'regex:/\A(?:[0-9]{1,8}|[0-9]{16}|[0-9]{3}-[0-9]{3}-[0-9]{2}-[0-9]{8})\z/'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => $hasta,
            'tienda_id' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', 'in:EMITIDA,ANULADA'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'correlativo.regex' => 'Ingresa un correlativo de 1 a 8 dígitos o el número fiscal completo de 16 dígitos (con o sin guiones).',
            'desde.date_format' => 'Selecciona una fecha inicial válida.',
            'hasta.date_format' => 'Selecciona una fecha final válida.',
            'hasta.after_or_equal' => 'La fecha final no puede ser anterior a la fecha inicial.',
            'tienda_id.integer' => 'Selecciona una sucursal válida.',
            'tienda_id.min' => 'Selecciona una sucursal válida.',
            'estado.in' => 'Selecciona un estado válido.',
        ];
    }
}
