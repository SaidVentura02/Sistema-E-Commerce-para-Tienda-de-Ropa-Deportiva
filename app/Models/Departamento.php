<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

//clase/modelo implementado para el manejo de tiendas
class Departamento extends Model
{
    protected $table = 'departamentos';

    protected $fillable = [
        'codigo',
        'nombre',
    ];

    public function municipios()
    {
        return $this->hasMany(Municipio::class);
    }
}
