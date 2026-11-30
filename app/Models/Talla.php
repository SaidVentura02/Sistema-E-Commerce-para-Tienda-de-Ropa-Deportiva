<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Talla extends Model
{
    protected $table = 'tallas';

    protected $fillable = [
        'nombre',
        'tipo',
        'orden',
        'stock_minimo',
    ];

    public function variantes()
    {
        return $this->hasMany(VarianteProducto::class, 'talla_id');
    }
}
