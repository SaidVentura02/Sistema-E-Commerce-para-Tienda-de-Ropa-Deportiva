<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetodoPago extends Model
{
    protected $table = 'metodos_pago';

    protected $fillable = ['nombre', 'requiere_referencia', 'activo'];

    protected $casts = [
        'requiere_referencia' => 'boolean',
        'activo' => 'boolean'
    ];

    public const TARJETA = 'Tarjeta de Crédito / Débito';
    public const TRANSFERENCIA = 'Transferencia Bancaria';

    public function compras()
    {
        return $this->hasMany(Compra::class, 'metodo_pago_id');
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopePermitidos($query)
    {
        return $query->whereIn('nombre', [self::TARJETA, self::TRANSFERENCIA]);
    }

    public function esTarjeta(): bool
    {
        return $this->nombre === self::TARJETA;
    }

    public function esTransferencia(): bool
    {
        return $this->nombre === self::TRANSFERENCIA;
    }
}
