<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $fillable = [
        'tienda_id', 'marca_id', 'categoria_id', 'disciplina_id',
        'nombre', 'slug', 'descripcion', 'genero',
        'precio', 'precio_oferta', 'destacado', 'activo',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'precio_oferta' => 'decimal:2',
        'destacado' => 'boolean',
        'activo' => 'boolean',
    ];

    //agregado para lo que son las tiendas
    public function tienda()
    {
        return $this->belongsTo(Tienda::class);
    }

    //para proveedores
    public function proveedores()
    {
        return $this->belongsToMany(Proveedor::class, 'proveedores_productos', 'producto_id', 'proveedor_id')->withPivot('costo_referencia', 'codigo_proveedor', 'activo')->withTimestamps();
    }

    public function marca(){
        return $this->belongsTo(Marca::class);
    }

    public function categoria(){
        return $this->belongsTo(Categoria::class);
    }

    public function disciplina(){
        return $this->belongsTo(Disciplina::class);
    }

    public function imagenes(){
        return $this->hasMany(ImagenProducto::class);
    }

    public function imagenPrincipal(){
        return $this->hasOne(ImagenProducto::class)->where('es_principal', true);
    }

    public function variantes(){
        return $this->hasMany(VarianteProducto::class, 'producto_id');
    }
}