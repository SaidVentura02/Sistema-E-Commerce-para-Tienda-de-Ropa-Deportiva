<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'role_id',
        'telefono',
        'rtn',
        'fecha_nacimiento',
        'email',
        'email_verified_at',
        'password',
        'activo'
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'activo' => 'boolean'
    ];

    public function getEdadAttribute(): ?int
    {
        return $this->fecha_nacimiento?->age;
    }

    public function cliente()
    {
        return $this->hasOne(Cliente::class);
    }

    public function getDescuentoAplicableAttribute(): array
    {
        $fechaNac = $this->cliente?->fecha_nacimiento ?? $this->fecha_nacimiento;
        if (!$fechaNac) {
            return ['id' => null, 'porcentaje' => 0.0, 'motivo' => null];
        }

        $edad = $fechaNac->age;
        $esCumple = $fechaNac->isBirthday();

        $descuento = DB::table('descuentos')
            ->where('activo', true)
            ->where(function ($q) use ($edad, $esCumple) {
                $q->where(function ($sub) use ($edad) {
                    $sub->where('tipo', 'EDAD')
                        ->where('edad_min', '<=', $edad)
                        ->where(function ($max) use ($edad) {
                            $max->whereNull('edad_max')->orWhere('edad_max', '>=', $edad);
                        });
                });

                if ($esCumple) {
                    $q->orWhere('tipo', 'CUMPLEANOS');
                }
            })
            ->orderByDesc('porcentaje')
            ->first();

        if (!$descuento) {
            return ['id' => null, 'porcentaje' => 0.0, 'motivo' => null];
        }

        return [
            'id'         => $descuento->id,
            'porcentaje' => round(((float) $descuento->porcentaje) / 100, 4),
            'motivo'     => $descuento->nombre,
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function direcciones()
    {
        return $this->hasMany(Direccion::class);
    }

    public function carritos()
    {
        return $this->hasMany(Carrito::class);
    }

    public function pedidos()
    {
        return $this->hasMany(Pedido::class);
    }

    public function comprasRegistradas()
    {
        return $this->hasMany(Compra::class, 'user_id');
    }

    public function comprasRecibidas()
    {
        return $this->hasMany(Compra::class, 'recibido_por');
    }

        public function movimientosFinancieros()
    {
        return $this->hasMany(MovimientoFinanciero::class, 'user_id');
    }

}