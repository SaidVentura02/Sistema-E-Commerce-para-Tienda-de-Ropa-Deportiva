<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // LONGBLOB en TiDB Cloud soporta imágenes de hasta ~5 MB sin problema
        DB::statement('ALTER TABLE productos ADD COLUMN imagen_blob LONGBLOB NULL AFTER descripcion');
        DB::statement('ALTER TABLE productos ADD COLUMN imagen_mime VARCHAR(60) NULL AFTER imagen_blob');
        DB::statement('ALTER TABLE productos ADD COLUMN modelo_3d VARCHAR(255) NULL AFTER imagen_mime');
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['imagen_blob', 'imagen_mime', 'modelo_3d']);
        });
    }
};