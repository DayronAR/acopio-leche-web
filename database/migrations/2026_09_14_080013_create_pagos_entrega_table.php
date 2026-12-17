<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos_entrega', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('liquidacion_id')->constrained('liquidaciones')->restrictOnDelete();
            $table->foreignUuid('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $table->decimal('monto', 10, 2);
            $table->timestamp('fecha_hora');
            $table->foreignUuid('encargado_id')->constrained('users')->restrictOnDelete();
            $table->string('metodo_pago')->default('EFECTIVO');
            $table->string('notas')->default('');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_entrega');
    }
};
