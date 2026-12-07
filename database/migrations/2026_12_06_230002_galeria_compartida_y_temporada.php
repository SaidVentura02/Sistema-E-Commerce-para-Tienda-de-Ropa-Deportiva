<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->boolean('temporada')->default(false);
        });
        Schema::create('galeria_binarios', function (Blueprint $table) {
            $table->foreignId('imagen_id')->primary()->constrained('imagenes_producto')->cascadeOnDelete();
            $table->string('mime', 60);
            $table->string('sha256', 64);
            $table->timestamps();
        });
        // Mismo tipo binario que las fotografias principales del proyecto.
        DB::statement('ALTER TABLE galeria_binarios ADD COLUMN contenido LONGBLOB NOT NULL');
        DB::statement('ALTER TABLE galeria_binarios ADD COLUMN miniatura LONGBLOB NULL');
    }
    public function down(): void
    {
        if (DB::table('galeria_binarios')->exists()) throw new RuntimeException('Existen fotografias compartidas: respaldarlas antes de revertir.');
        Schema::dropIfExists('galeria_binarios');
        Schema::table('productos', fn (Blueprint $table) => $table->dropColumn('temporada'));
    }
};
