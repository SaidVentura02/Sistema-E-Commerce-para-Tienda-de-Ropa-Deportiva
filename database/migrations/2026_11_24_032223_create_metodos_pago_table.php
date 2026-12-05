<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metodos_pago', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 50)->unique();
            $table->boolean('requiere_referencia')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        DB::statement("ALTER TABLE metodos_pago ADD CONSTRAINT chk_metodos_pago_nombre CHECK (nombre IN ('EFECTIVO','TARJETA_CREDITO','TARJETA_DEBITO','Tarjeta de Crédito / Débito','Transferencia Bancaria'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('metodos_pago');
    }
};