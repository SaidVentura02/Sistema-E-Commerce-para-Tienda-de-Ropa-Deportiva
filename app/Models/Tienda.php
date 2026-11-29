<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tienda extends Model
{
    protected $table = 'tiendas';

    protected $fillable = [
        'nombre',
        'rtn',
        'codigo_establecimiento',
        'direccion',
        'telefono',
    ];

    public function caiRangos()
    {
        return $this->hasMany(CaiRango::class, 'tienda_id');
    }
}