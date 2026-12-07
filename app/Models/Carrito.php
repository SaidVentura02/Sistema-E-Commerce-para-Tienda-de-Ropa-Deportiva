<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Carrito extends Model
{
    protected $fillable = ['user_id', 'tienda_id', 'estado'];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tienda()
    {
        return $this->belongsTo(Tienda::class);
    }

    public function items()
    {
        return $this->hasMany(CarritoItem::class);
    }
}