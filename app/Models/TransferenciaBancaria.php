<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransferenciaBancaria extends Model
{
    protected $table = 'transferencias_bancarias';

    protected $fillable = [
        'cuenta_bancaria_id', 'compra_id', 'pedido_id', 'referencia',
        'naturaleza', 'monto', 'fecha_transferencia', 'estado', 'concepto'
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'fecha_transferencia' => 'datetime'
    ];

    public const INGRESO = 'INGRESO';
    public const EGRESO = 'EGRESO';

    public const DISPONIBLE = 'DISPONIBLE';
    public const CONSUMIDA = 'CONSUMIDA';
    public const ANULADA = 'ANULADA';

    public function cuenta()
    {
        return $this->belongsTo(CuentaBancaria::class, 'cuenta_bancaria_id');
    }

    public function compra()
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }

    public function movimiento()
    {
        return $this->hasOne(MovimientoFinanciero::class, 'transferencia_bancaria_id');
    }

    public function scopeDisponibles($query)
    {
        return $query->where('estado', self::DISPONIBLE);
    }

    public function scopeConsumidas($query)
    {
        return $query->where('estado', self::CONSUMIDA);
    }

    public function scopeIngresos($query)
    {
        return $query->where('naturaleza', self::INGRESO);
    }

    public function scopeEgresos($query)
    {
        return $query->where('naturaleza', self::EGRESO);
    }

    public function estaDisponible(): bool
    {
        return $this->estado === self::DISPONIBLE;
    }

    public function esIngreso(): bool
    {
        return $this->naturaleza === self::INGRESO;
    }

    public function esEgreso(): bool
    {
        return $this->naturaleza === self::EGRESO;
    }
}
