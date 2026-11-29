<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CaiRango extends Model
{
    protected $table = 'cai_rangos';

    protected $fillable = [
        'tienda_id',
        'cai',
        'punto_emision',
        'tipo_documento',
        'rango_inicial',
        'rango_final',
        'numero_actual',
        'fecha_limite_emision',
        'activo',
    ];

    protected $casts = [
        'fecha_limite_emision' => 'date',
        'activo' => 'boolean',
    ];

    public function tienda()
    {
        return $this->belongsTo(Tienda::class, 'tienda_id');
    }

    public function facturas()
    {
        return $this->hasMany(Factura::class, 'cai_rango_id');
    }
}