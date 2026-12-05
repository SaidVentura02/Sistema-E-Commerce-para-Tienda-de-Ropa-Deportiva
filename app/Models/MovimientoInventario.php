<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';
    protected $fillable = [
        'variante_id',
        'user_id',
        'tienda_id',
        'tipo',
        'cantidad',
        'motivo',
        'stock_anterior',
        'stock_posterior',
        'referencia',
        'compra_detalle_id',
        'motivo_salida',
        'destino',
        'destinatario',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'stock_anterior' => 'integer',
        'stock_posterior' => 'integer'
    ];

    public function variante()
    {
        return $this->belongsTo(VarianteProducto::class, 'variante_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tienda()
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    public function compraDetalle()
    {
        return $this->belongsTo(CompraDetalle::class, 'compra_detalle_id');
    }

}
