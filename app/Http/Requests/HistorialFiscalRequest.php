<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HistorialFiscalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->activo && in_array($this->user()->role?->nombre, ['Administrador','Operador','Vendedor'], true);
    }

    public function rules(): array
    {
        return [
            'desde' => ['nullable','date_format:Y-m-d'],
            'hasta' => ['nullable','date_format:Y-m-d','after_or_equal:desde'],
            'correlativo' => ['nullable','regex:/^(?:[0-9]{1,8}|[0-9]{16}|[0-9]{3}-[0-9]{3}-[0-9]{2}-[0-9]{8})$/'],
            'tienda_id' => ['nullable','integer','exists:tiendas,id'],
            'estado' => ['nullable','in:EMITIDA,ANULADA,BORRADOR'],
        ];
    }
}
