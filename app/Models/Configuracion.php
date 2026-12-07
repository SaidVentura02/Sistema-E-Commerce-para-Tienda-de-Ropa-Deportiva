<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Configuracion extends Model
{
    protected $table = 'configuraciones';
    protected $fillable = ['clave', 'valor', 'descripcion'];

    public static function obtener(string $clave, mixed $predeterminado = null): mixed
    {
        return static::where('clave', $clave)->value('valor') ?? $predeterminado;
    }

    public static function establecer(string $clave, string $valor, ?string $descripcion = null): self
    {
        return static::updateOrCreate(['clave' => $clave], ['valor' => $valor, 'descripcion' => $descripcion]);
    }

    public static function stockMinimo(): int
    {
        return max(3, (int) static::obtener('stock_minimo', 3));
    }
}
