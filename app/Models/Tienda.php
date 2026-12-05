<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tienda extends Model
{
    protected $table = 'tiendas';

    protected $fillable = [
        'municipio_id',
        'nombre',
        'razon_social',
        'rtn',
        'codigo_establecimiento',
        'direccion',
        'telefono',
        'correo',
        'activa',
    ];

    protected $casts = [
        'activa' => 'boolean',
    ];

    public function municipio()
    {
        return $this->belongsTo(Municipio::class);
    }

    public function productos()
    {
        return $this->hasMany(Producto::class, 'tienda_id');
    }

    public function inventarios()
    {
        return $this->hasMany(Inventario::class, 'tienda_id');
    }

    public function caiRangos()
    {
        return $this->hasMany(CaiRango::class, 'tienda_id');
    }

    public function compras()
    {
        return $this->hasMany(Compra::class, 'tienda_id');
    }

}