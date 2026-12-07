<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CarritoItem extends Model
{
    protected $table = 'carrito_items';
    protected $fillable = ['carrito_id', 'variante_id', 'cantidad'];
    protected $casts = ['cantidad' => 'integer'];

    public function carrito()
    {
        return $this->belongsTo(Carrito::class);
    }

    public function variante()
    {
        return $this->belongsTo(VarianteProducto::class, 'variante_id');
    }
}