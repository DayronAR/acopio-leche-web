<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migración de alcance (catch-up), no de esquema nuevo: create_users_table.php ya declara
 * `acopiador_id` (apuntando a la ficha `acopiadores`, no directo a `centros_acopio`) y así lo
 * hará siempre para quien clone el repo. Pero la base de datos de este equipo fue migrada ANTES
 * de ese cambio de esquema — alguien editó la migración ya ejecutada en vez de crear una nueva,
 * así que `users` se quedó con la columna vieja `centro_acopio_id` (mismo caso que ya documenta
 * el README en "Reglas de migraciones", y el mismo que
 * 2026_09_23_100007_1_add_centro_acopio_id_to_acopiadores_table.php ya resolvió del lado de
 * `acopiadores`).
 *
 * Sin remapeo de datos: verificado antes de esta migración que, en el entorno que la necesitaba,
 * el único usuario real con esa columna la tenía en NULL (ningún ACOPIADOR real que remapear a
 * su ficha), así que un DROP + ADD directo no pierde nada.
 *
 * Nombrada "100007_2" (después de "100007_1", antes de "100008") por la misma razón que esa: no
 * depender del orden ni quedar bloqueada por la migración rota de Producción de Derivados.
 *
 * El guard con hasColumn() la vuelve segura también en instalación limpia: ahí
 * create_users_table ya trae `acopiador_id` y nunca tuvo `centro_acopio_id`, así que esta
 * migración no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'acopiador_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('centro_acopio_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignUuid('acopiador_id')->nullable()->after('nombre_completo')
                ->constrained('acopiadores')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // No revierte: recrear centro_acopio_id aquí también lo haría en instalaciones limpias
        // (donde esa columna nunca debió existir). Revertir el esquema de users es
        // responsabilidad de create_users_table.php, no de este catch-up.
    }
};
