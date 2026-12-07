<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoFinanciero extends Model
{
    protected $table = 'movimientos_financieros';

    protected $fillable = [
        'cuenta_bancaria_id', 'transferencia_bancaria_id', 'compra_id', 'pago_id',
        'user_id', 'tipo', 'naturaleza', 'monto', 'saldo_anterior',
        'saldo_posterior', 'referencia', 'concepto', 'fecha_movimiento'
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'saldo_anterior' => 'decimal:2',
        'saldo_posterior' => 'decimal:2',
        'fecha_movimiento' => 'datetime'
    ];

    public const APERTURA = 'APERTURA';
    public const VENTA = 'VENTA';
    public const COMPRA = 'COMPRA';
    public const GASTO = 'GASTO';

    public const INGRESO = 'INGRESO';
    public const EGRESO = 'EGRESO';

    public function cuenta()
    {
        return $this->belongsTo(CuentaBancaria::class, 'cuenta_bancaria_id');
    }

    public function transferencia()
    {
        return $this->belongsTo(TransferenciaBancaria::class, 'transferencia_bancaria_id');
    }

    public function compra()
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeIngresos($query)
    {
        return $query->where('naturaleza', self::INGRESO);
    }

    public function scopeEgresos($query)
    {
        return $query->where('naturaleza', self::EGRESO);
    }

    public function scopeVentas($query)
    {
        return $query->where('tipo', self::VENTA);
    }

    public function scopeCompras($query)
    {
        return $query->where('tipo', self::COMPRA);
    }

    public function scopeGastos($query)
    {
        return $query->where('tipo', self::GASTO);
    }

    public function esIngreso(): bool
    {
        return $this->naturaleza === self::INGRESO;
    }

    public function esEgreso(): bool
    {
        return $this->naturaleza === self::EGRESO;
    }

    public function getMontoFirmadoAttribute(): string
    {
        return $this->esEgreso() ? '-' . $this->monto : $this->monto;
    }
}