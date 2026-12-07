<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompraDetalle extends Model
{
    protected $table = 'compra_detalles';

    protected $fillable = [
        'compra_id', 'variante_id', 'cantidad', 'costo_unitario', 'descuento', 'tasa_impuesto', 'impuesto'
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'costo_unitario' => 'decimal:2',
        'descuento' => 'decimal:2',
        'tasa_impuesto' => 'decimal:2',
        'impuesto' => 'decimal:2'
    ];

    public function compra()
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function variante()
    {
        return $this->belongsTo(VarianteProducto::class, 'variante_id');
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoInventario::class, 'compra_detalle_id');
    }

        public function getSubtotalAttribute(): string
    {
        return number_format($this->cantidad * (float) $this->costo_unitario, 2, '.', '');
    }

    public function getBaseImponibleAttribute(): string
    {
        return number_format((float) $this->subtotal - (float) $this->descuento, 2, '.', '');
    }

    public function getTotalAttribute(): string
    {
        return number_format((float) $this->base_imponible + (float) $this->impuesto, 2, '.', '');
    }

}
