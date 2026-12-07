<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Apartado extends Model
{
     protected $table = 'apartados';

    protected $fillable = [
        'user_id',
        'tienda_id',
        'variante_id',
        'cantidad',
        'fecha_apartado',
        'fecha_expiracion',
        'estado',
    ];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function variante()
    {
        return $this->belongsTo(VarianteProducto::class, 'variante_id');
    }

    public function tienda(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }
}
