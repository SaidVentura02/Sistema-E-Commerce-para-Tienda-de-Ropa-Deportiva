<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('descuentos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->string('tipo', 30); // EDAD | CUMPLEANOS
            $table->unsignedTinyInteger('edad_min')->nullable();
            $table->unsignedTinyInteger('edad_max')->nullable();
            $table->decimal('porcentaje', 5, 2);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        DB::table('descuentos')->insert([
            [
                'nombre'     => 'Descuento Cuarta Edad (30%)',
                'tipo'       => 'EDAD',
                'edad_min'   => 80,
                'edad_max'   => null,
                'porcentaje' => 30.00,
                'activo'     => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nombre'     => 'Descuento Tercera Edad (25%)',
                'tipo'       => 'EDAD',
                'edad_min'   => 60,
                'edad_max'   => 79,
                'porcentaje' => 25.00,
                'activo'     => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nombre'     => 'Descuento Especial de Cumpleaños (10%)',
                'tipo'       => 'CUMPLEANOS',
                'edad_min'   => null,
                'edad_max'   => null,
                'porcentaje' => 10.00,
                'activo'     => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        if (Schema::hasTable('facturas') && !Schema::hasColumn('facturas', 'descuento_id')) {
            Schema::table('facturas', function (Blueprint $table) {
                $table->unsignedBigInteger('descuento_id')->nullable()->after('tasa_impuesto_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('facturas') && Schema::hasColumn('facturas', 'descuento_id')) {
            Schema::table('facturas', function (Blueprint $table) {
                $table->dropColumn('descuento_id');
            });
        }
        Schema::dropIfExists('descuentos');
    }
};