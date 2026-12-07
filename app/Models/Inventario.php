<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventario extends Model
{
    protected $table = 'inventarios';
    protected $fillable = ['variante_id', 'tienda_id', 'stock', 'costo_promedio'];
    protected $casts = ['stock' => 'integer', 'costo_promedio' => 'decimal:4'];

    public function variante()
    {
        return $this->belongsTo(VarianteProducto::class, 'variante_id');
    }

    public function tienda()
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    public function scopeCriticos($query, ?int $umbral = null)
    {
        return $query->where('stock', '<=', $umbral ?? Configuracion::stockMinimo())
            ->whereHas('tienda', fn($q) => $q->where('activa', true))
            ->whereHas('variante', fn($q) => $q->where('activo', true)->whereHas('producto', fn($p) => $p->where('activo', true)));
    }

    // Stock libre de reservas vigentes. Consulta parametrizada y correlacionada por sucursal.
    public function scopeConDisponible($query)
    {
        return $query->whereRaw('inventarios.stock > COALESCE((SELECT SUM(a.cantidad) FROM apartados a WHERE a.variante_id = inventarios.variante_id AND a.tienda_id = inventarios.tienda_id AND a.estado = ? AND a.fecha_expiracion > ?), 0)', ['ACTIVO', now()]);
    }
}
