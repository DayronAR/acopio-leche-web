<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): identificación del
 * comprobante interno emitido por esta venta (ver App\Domain\Venta) — asignada una sola vez al
 * registrar, nunca reasignada. No nullable: la tabla `ventas` no tiene filas antes de esta
 * migración (Fase 3 recién se desplegó), así que no hace falta backfill.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->string('tipo_comprobante')->after('total');
            $table->string('serie')->after('tipo_comprobante');
            $table->unsignedInteger('correlativo')->after('serie');
            $table->unique(['serie', 'correlativo']);
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->dropUnique(['serie', 'correlativo']);
            $table->dropColumn(['tipo_comprobante', 'serie', 'correlativo']);
        });
    }
};
