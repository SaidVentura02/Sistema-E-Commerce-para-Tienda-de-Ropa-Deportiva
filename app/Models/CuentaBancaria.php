<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CuentaBancaria extends Model
{
    protected $table = 'cuentas_bancarias';

    protected $fillable = ['nombre', 'banco', 'numero_cuenta', 'moneda', 'activa'];

    protected $casts = [
        'saldo' => 'decimal:2',
        'activa' => 'boolean'
    ];

    public function transferencias()
    {
        return $this->hasMany(TransferenciaBancaria::class, 'cuenta_bancaria_id');
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoFinanciero::class, 'cuenta_bancaria_id');
    }

    public function scopeActivas($query)
    {
        return $query->where('activa', true);
    }

    public function scopeEnLempiras($query)
    {
        return $query->where('moneda', 'HNL');
    }
}