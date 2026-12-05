<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    protected $table = 'proveedores';

    protected $fillable = [
        'municipio_id',
        'nombre',
        'rtn',
        'telefono',
        'correo',
        'direccion',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function municipio()
    {
        return $this->belongsTo(Municipio::class);
    }

        public function productos()
    {
        return $this->belongsToMany(Producto::class, 'proveedores_productos', 'proveedor_id', 'producto_id')->withPivot('costo_referencia', 'codigo_proveedor', 'activo')->withTimestamps();
    }

    public function marcas()
    {
        return $this->belongsToMany(Marca::class, 'proveedores_marcas', 'proveedor_id', 'marca_id')->withTimestamps();
    }

     public function compras()
    {
        return $this->hasMany(Compra::class, 'proveedor_id');
    }

}