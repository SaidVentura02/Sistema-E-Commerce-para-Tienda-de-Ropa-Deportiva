<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Marca extends Model
{
    protected $fillable = ['nombre', 'logo', 'activa'];

    protected $casts = ['activa' => 'boolean'];

    public function proveedores()
    {
        return $this->belongsToMany(Proveedor::class, 'proveedores_marcas', 'marca_id', 'proveedor_id')->withTimestamps();
    }

    public function productos()
    {
        return $this->hasMany(Producto::class);
    }
}