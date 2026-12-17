<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paradas_ruta', function (Blueprint $table) {
            // Nullable a nivel de base de datos: las paradas creadas antes de la Fase 3 no
            // tienen ninguna ubicación asociada y no se les inventa un dato. Toda parada NUEVA
            // la exige a nivel de aplicación (GuardarRutaAcopio).
            $table->foreignUuid('ubicacion_proveedor_id')->nullable()->after('proveedor_id')
                ->constrained('ubicaciones_proveedor')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('paradas_ruta', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ubicacion_proveedor_id');
        });
    }
};
