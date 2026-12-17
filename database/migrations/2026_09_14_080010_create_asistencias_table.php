<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asistencias', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('reunion_id')->constrained('reuniones')->cascadeOnDelete();
            // actor_id es una referencia polimórfica según tipo_actor (proveedores o
            // acopiadores): no lleva FK física porque puede apuntar a cualquiera de las dos
            // tablas, igual que en el modelo Kotlin (actorId: String + tipoActor discrimina).
            $table->uuid('actor_id');
            $table->string('tipo_actor');
            $table->boolean('presente');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asistencias');
    }
};
