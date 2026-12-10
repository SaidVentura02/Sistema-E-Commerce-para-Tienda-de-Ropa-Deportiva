<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Factura extends Model
{
    protected $table = 'facturas';

    protected $fillable = [
        'pedido_id',
        'cai_rango_id',
        'correlativo',
        'fecha_emision',
        'rtn_cliente',
        'nombre_cliente',
        'tasa_impuesto_id',
        'subtotal',
        'descuentos',
        'isv',
        'total',
        'estado',
    ];

    protected $casts = [
        'fecha_emision' => 'datetime',
    ];

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function caiRango()
    {
        return $this->belongsTo(CaiRango::class, 'cai_rango_id');
    }

    public function detalles()
    {
        return $this->hasMany(FacturaDetalle::class, 'factura_id');
    }

    public function scopeVisiblesParaCliente(Builder $query, int $usuarioId): Builder
    {
        return $query->whereHas('pedido', fn (Builder $pedido) => $pedido->where('user_id', $usuarioId))
            ->whereNotNull('correlativo')->whereNotNull('fecha_emision')
            ->whereIn('estado', ['EMITIDA', 'ANULADA']);
    }

    // Accesor para obtener los 16 caracteres oficiales SAR (ej. 000-001-01-00000001)
    public function getNumeroFacturaFormateadoAttribute(): string
    {
        $est = $this->caiRango?->tienda?->codigo_establecimiento ?? '000';
        $pe  = $this->caiRango?->punto_emision ?? '001';
        $td  = $this->caiRango?->tipo_documento ?? '01';
        $cor = str_pad((string) ($this->correlativo ?? 0), 8, '0', STR_PAD_LEFT);

        return "{$est}-{$pe}-{$td}-{$cor}";
    }
}