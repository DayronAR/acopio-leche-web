<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Valores del sistema que no son datos del acopio. Por ahora la "generación de los datos": un
 * id que cambia cada vez que se vacía el sistema (acopio:vaciar-datos). La API lo manda en cada
 * respuesta (header X-Datos-Generacion) y la app, al ver uno distinto, borra su copia local.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estado_sistema', function (Blueprint $table) {
            $table->string('clave')->primary();
            $table->string('valor');
            $table->timestamps();
        });

        DB::table('estado_sistema')->insert([
            'clave' => 'generacion_datos',
            'valor' => (string) Str::uuid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('estado_sistema');
    }
};
