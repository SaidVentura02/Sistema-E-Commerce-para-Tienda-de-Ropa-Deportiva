<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Services\ImagenProductoService;

class Producto extends Model
{
    protected $fillable = [
        'tienda_id', 'marca_id', 'categoria_id', 'disciplina_id',
        'nombre', 'slug', 'descripcion',
        'imagen_blob', 'imagen_mime', 'modelo_3d',
        'genero', 'precio', 'precio_oferta', 'destacado', 'activo',
    ];

    protected $hidden = ['imagen_blob'];

    protected $casts = [
        'precio' => 'decimal:2',
        'precio_oferta' => 'decimal:2',
        'destacado' => 'boolean',
        'activo' => 'boolean',
    ];

    public function tienda()
    {
        return $this->belongsTo(Tienda::class);
    }

    public function proveedores()
    {
        return $this->belongsToMany(Proveedor::class, 'proveedores_productos', 'producto_id', 'proveedor_id')->withPivot('costo_referencia', 'codigo_proveedor', 'activo')->withTimestamps();
    }

    public function marca()
    {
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

    public function scopeDisponibleEnSucursal($query, int $tienda_id)
    {
        return $query->where('activo', true)->whereHas('variantes', function ($q) use ($tienda_id) {
            $q->where('activo', true)->whereHas('inventarios', fn($i) => $i->where('tienda_id', $tienda_id)->where('stock', '>', 0));
        });
    }

    public function getUrlImagenAttribute(): ?string
    {
        $ruta = $this->relationLoaded('imagenPrincipal') ? $this->imagenPrincipal?->ruta : null;
        if ($url = ImagenProductoService::urlArchivo($ruta)) {
            return $url;
        }
        if (!empty($this->imagen_mime)) {
            $parametros = ['id' => $this->id];

            if (ImagenProductoService::rutaControlada($ruta)) {
                $parametros['v'] = basename($ruta);
            }

            return route('productos.imagen', $parametros);
        }
        if ($ruta && is_file(public_path($ruta))) {
            return asset($ruta);
        }
        return null;
    }
    public function getUrlMiniaturaAttribute(): ?string
    {
        $ruta = $this->relationLoaded('imagenPrincipal') ? $this->imagenPrincipal?->ruta : null;
        if ($url = ImagenProductoService::urlArchivo($ruta, true)) {
            return $url;
        }
        if (empty($this->imagen_mime) && $ruta && is_file(public_path($ruta))) {
            return ImagenProductoService::urlConMiniatura($ruta, true);
        }
        return $this->url_imagen;
    }
}