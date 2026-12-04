<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $fillable = [
        'tienda_id', 'marca_id', 'categoria_id', 'disciplina_id',
        'nombre', 'slug', 'descripcion',
        'imagen_blob', 'imagen_mime', 'modelo_3d',
        'genero', 'precio', 'precio_oferta', 'destacado', 'activo',
    ];

    protected $hidden = [
        'imagen_blob',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'precio_oferta' => 'decimal:2',
        'destacado' => 'boolean',
        'activo' => 'boolean',
    ];

<<<<<<< HEAD
    //agregado para lo que son las tiendas
    public function tienda()
    {
        return $this->belongsTo(Tienda::class);
    }

    public function marca(){
=======
    public function marca()
    {
>>>>>>> origin/mario
        return $this->belongsTo(Marca::class);
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function disciplina()
    {
        return $this->belongsTo(Disciplina::class);
    }

    public function imagenes()
    {
        return $this->hasMany(ImagenProducto::class);
    }

    public function imagenPrincipal()
    {
        return $this->hasOne(ImagenProducto::class)->where('es_principal', true);
    }

    public function variantes()
    {
        return $this->hasMany(VarianteProducto::class, 'producto_id');
    }

    /**
     * Devuelve la URL de la imagen desde TiDB Cloud si existe,
     * o respalda con la tabla imagenes_productos si aún no se migra.
     */
    public function getUrlImagenAttribute(): ?string
    {
        if (!empty($this->imagen_mime)) {
            return route('productos.imagen', $this->id);
        }

        if ($this->relationLoaded('imagenPrincipal') && $this->imagenPrincipal && file_exists(public_path($this->imagenPrincipal->ruta))) {
            return asset($this->imagenPrincipal->ruta);
        }

        return null;
    }
}