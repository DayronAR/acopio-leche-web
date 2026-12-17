<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migración de alcance (catch-up), no de esquema nuevo: create_proveedores_table.php ya
 * declara softDeletes() y así lo hará siempre para quien clone el repo. Pero la base de datos
 * de este equipo fue migrada ANTES de que esa línea existiera en el archivo — alguien editó
 * la migración ya ejecutada en vez de crear una nueva, así que la columna nunca llegó a la
 * base real (ver README: "Reglas de migraciones"). Esta migración pone al día a los entornos
 * que ya corrieron la versión vieja de create_proveedores_table.
 *
 * El guard con hasColumn() la vuelve segura también en instalación limpia: ahí
 * create_proveedores_table ya trae la columna, así que esta migración no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('proveedores', 'deleted_at')) {
            return;
        }

        Schema::table('proveedores', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        // No revierte: dropear deleted_at aquí también lo dropearía en instalaciones limpias
        // (donde esta columna es responsabilidad de create_proveedores_table, no de esta
        // migración). Revertir el soft-delete de proveedores es responsabilidad de esa
        // migración original, no de este catch-up.
    }
};
