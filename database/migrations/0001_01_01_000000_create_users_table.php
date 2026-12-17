<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tabla users adaptada a App\Domain\Usuario (RF-01): sin email, con rol y aislamiento
        // por acopiador / proveedor. UUID como identificador (no autoincremento) para que la
        // futura sincronización con la app móvil no choque con ids secuenciales.
        //
        // El centro de acopio NO vive aquí: un usuario ACOPIADOR apunta a su ficha de
        // acopiadores, y es esa ficha la que guarda el centro (acopiadores.centro_acopio_id).
        // La clave foránea de acopiador_id se añade en create_acopiadores_table, que es la
        // migración donde ya existe la tabla destino.
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nombre_usuario')->unique();
            $table->string('password');
            $table->string('rol');
            $table->string('nombre_completo');
            $table->uuid('acopiador_id')->nullable();
            $table->uuid('proveedor_id')->nullable();
            $table->unsignedTinyInteger('intentos_fallidos')->default(0);
            $table->timestamp('ultimo_intento_fallido_en')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->uuid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('sessions');
    }
};
