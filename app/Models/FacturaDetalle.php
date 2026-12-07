<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FacturaDetalle extends Model
{
    protected $table = 'factura_detalles';

    protected $fillable = [
        'factura_id',
        'variante_id',
        'descripcion',
        'cantidad',
        'precio_unitario',
        'descuento',
    ];

    public function factura()
    {
        return $this->belongsTo(Factura::class, 'factura_id');
    }

    public function getSubtotalLineaAttribute(): float
    {
        return ($this->cantidad * $this->precio_unitario) - $this->descuento;
    }
}