<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('acopiadores', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre');
            // El centro de acopio del personal de ruta vive aquí, no en users: la cuenta de
            // acceso (users.acopiador_id) solo apunta a esta ficha.
            $table->foreignUuid('centro_acopio_id')->constrained('centros_acopio')->restrictOnDelete();
            $table->string('vehiculo');
            // sectoresAsignados: List<String> en Kotlin -> JSON aquí (lista de textos de Sector).
            $table->json('sectores_asignados');
            $table->timestamps();
        });

        // La columna users.acopiador_id se crea en create_users_table; su clave foránea se
        // añade aquí porque es el primer punto en el que la tabla acopiadores ya existe.
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('acopiador_id')->references('id')->on('acopiadores')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['acopiador_id']);
        });

        Schema::dropIfExists('acopiadores');
    }
};
