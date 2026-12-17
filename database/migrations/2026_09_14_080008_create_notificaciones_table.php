<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('destinatario_id')->constrained('users')->cascadeOnDelete();
            $table->string('tipo');
            $table->text('mensaje');
            $table->timestamp('fecha_envio');
            $table->boolean('sonido_distintivo')->default(true);
            // EXTENSIÓN PROPUESTA — pendiente de validar con el interesado
            $table->boolean('leida')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};
