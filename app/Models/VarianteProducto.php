<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VarianteProducto extends Model
{
    protected $table = 'variantes_productos';

    protected $fillable = [
        'producto_id',
        'talla_id',
        'color_id',
        'sku',
        'codigo_barras',
        'stock',
        'activo',
    ];

    public function producto(){
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function talla(){
        return $this->belongsTo(Talla::class, 'talla_id');
    }

    public function color(){
        return $this->belongsTo(Color::class, 'color_id');
    }

    public function apartados(){
        return $this->hasMany(Apartado::class, 'variante_id');
    }

    public function movimientos(){
        return $this->hasMany(MovimientoInventario::class, 'variante_id');
    }

    public function inventarios()
    {
        return $this->hasMany(Inventario::class, 'variante_id');
    }

    public function scopeCriticas($query, ?int $umbral = null)
    {
        return $query->where('variantes_productos.activo', true)
            ->whereHas('producto', fn($q) => $q->where('activo', true))
            ->where('variantes_productos.stock', '<=', $umbral ?? Configuracion::stockMinimo());
    }

    public function compraDetalles()
    {
        return $this->hasMany(CompraDetalle::class, 'variante_id');
    }

}
