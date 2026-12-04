<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('telefono', 20)->nullable();
            $table->string('rtn', 20)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->timestamps();
        });

        // Migrar datos existentes de usuarios con rol Cliente hacia la tabla clientes
        $rolClienteId = DB::table('roles')->where('nombre', 'Cliente')->value('id');
        if ($rolClienteId) {
            $usuariosClientes = DB::table('users')->where('role_id', $rolClienteId)->get();
            foreach ($usuariosClientes as $u) {
                DB::table('clientes')->insert([
                    'user_id'          => $u->id,
                    'telefono'         => $u->telefono ?? null,
                    'rtn'              => $u->rtn ?? null,
                    'fecha_nacimiento' => $u->fecha_nacimiento ?? null,
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};