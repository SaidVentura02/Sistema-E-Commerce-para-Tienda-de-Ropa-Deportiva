<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Municipio extends Model
{
    protected $table = 'municipios';

    protected $fillable = [
        'departamento_id',
        'codigo',
        'nombre',
    ];

    public function departamento()
    {
        return $this->belongsTo(Departamento::class);
    }

    public function tiendas()
    {
        return $this->hasMany(Tienda::class);
    }

    public function proveedores()
    {
        return $this->hasMany(Proveedor::class);
    }
}
