<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Compra extends Model
{
    protected $table = 'compras';

    protected $fillable = [
        'proveedor_id', 'tienda_id', 'user_id', 'numero_factura_proveedor', 'fecha_compra', 'estado',
        'subtotal', 'descuento', 'impuesto', 'total', 'metodo_pago_id', 'estado_pago',
        'referencia_pago', 'fecha_pago', 'fecha_recepcion', 'recibido_por', 'historica', 'observaciones'
    ];

    protected $casts = [
        'fecha_compra' => 'date',
        'fecha_pago' => 'datetime',
        'fecha_recepcion' => 'datetime',
        'subtotal' => 'decimal:2',
        'descuento' => 'decimal:2',
        'impuesto' => 'decimal:2',
        'total' => 'decimal:2',
        'historica' => 'boolean'
    ];

    public const BORRADOR = 'BORRADOR';
    public const RECIBIDA = 'RECIBIDA';
    public const ANULADA = 'ANULADA';
    public const PAGO_PENDIENTE = 'PENDIENTE';
    public const PAGO_APROBADO = 'APROBADO';

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function tienda()
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function receptor()
    {
        return $this->belongsTo(User::class, 'recibido_por');
    }

    public function metodoPago()
    {
        return $this->belongsTo(MetodoPago::class, 'metodo_pago_id');
    }

    public function detalles()
    {
        return $this->hasMany(CompraDetalle::class, 'compra_id');
    }

    public function getEstadoVisibleAttribute(): string
    {
        return match (true) {
            $this->estado === self::ANULADA => 'ANULADA',
            $this->estado === self::RECIBIDA => 'RECIBIDA',
            $this->estado === self::BORRADOR && $this->estado_pago === self::PAGO_APROBADO => 'PENDIENTE_RECEPCION',
            default => $this->estado
        };
    }

    public function scopeEditables($query)
    {
        return $query->where('estado', self::BORRADOR)->where('estado_pago', self::PAGO_PENDIENTE)->where('historica', false);
    }

    public function scopePendientesRecepcion($query)
    {
        return $query->where('estado', self::BORRADOR)->where('estado_pago', self::PAGO_APROBADO)->where('historica', false);
    }

    public function scopeRecibidas($query)
    {
        return $query->where('estado', self::RECIBIDA);
    }

    public function scopeHistoricas($query)
    {
        return $query->where('historica', true);
    }

    public function esEditable(): bool
    {
        return $this->estado === self::BORRADOR && $this->estado_pago === self::PAGO_PENDIENTE && !$this->historica;
    }

    public function puedeRecibirse(): bool
    {
        return $this->estado === self::BORRADOR && $this->estado_pago === self::PAGO_APROBADO && !$this->historica;
    }

    public function getBaseImponibleAttribute(): string
    {
        return number_format((float) $this->subtotal - (float) $this->descuento, 2, '.', '');
    }

    public function transferenciasBancarias()
    {
        return $this->hasMany(TransferenciaBancaria::class, 'compra_id');
    }

    public function movimientoFinanciero()
    {
        return $this->hasOne(MovimientoFinanciero::class, 'compra_id');
    }

}
