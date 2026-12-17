<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('producciones_derivado', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('tipo_producto');
            $table->string('codigo_lote');
            $table->decimal('cantidad_unidades', 10, 2);
            $table->date('fecha_produccion');
            $table->foreignUuid('responsable_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('producciones_derivado');
    }
};
