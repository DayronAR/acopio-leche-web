<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migración de alcance (catch-up), no de esquema nuevo: create_acopiadores_table.php ya declara
 * `centro_acopio_id` y así lo hará siempre para quien clone el repo. Pero la base de datos de
 * este equipo fue migrada ANTES de que esa columna existiera en el archivo — alguien editó la
 * migración ya ejecutada en vez de crear una nueva, así que la columna nunca llegó a la base
 * real (mismo caso que ya documenta el README en "Reglas de migraciones", ahora repetido con
 * `acopiadores.centro_acopio_id`). Esta migración pone al día a los entornos que ya corrieron
 * la versión vieja de create_acopiadores_table.
 *
 * Nombrada "100007_1" (entre 100007 y 100008) a propósito: 2026_09_23_100008_producciones_
 * derivado_con_varias_recetas está rota en MySQL (identificador de FK demasiado largo, ver
 * docs/api-contrato.md) y bloquea cualquier migración posterior en el orden normal — esta
 * columna es independiente de esa migración, así que se ordena ANTES para no quedar bloqueada
 * por un problema de otro módulo que no es parte de este encargo.
 *
 * Sin backfill: verificado antes de esta migración que `acopiadores` tenía 0 filas en el entorno
 * que la necesitaba, así que la columna se agrega NOT NULL directamente, igual que el archivo
 * original — no hace falta nullable ni un valor por defecto para filas existentes.
 *
 * El guard con hasColumn() la vuelve segura también en instalación limpia: ahí
 * create_acopiadores_table ya trae la columna, así que esta migración no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('acopiadores', 'centro_acopio_id')) {
            return;
        }

        Schema::table('acopiadores', function (Blueprint $table) {
            $table->foreignUuid('centro_acopio_id')->after('nombre')
                ->constrained('centros_acopio')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // No revierte: dropear centro_acopio_id aquí también lo dropearía en instalaciones
        // limpias (donde esta columna es responsabilidad de create_acopiadores_table, no de
        // esta migración). Revertir el esquema de acopiadores es responsabilidad de esa
        // migración original, no de este catch-up.
    }
};
