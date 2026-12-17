<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Regla confirmada por el usuario: un acopiador solo puede tener UNA ruta EN_CURSO a la
     * vez — al cerrarla (FINALIZADA) queda libre para una ruta nueva, mismo criterio que la
     * exclusividad de proveedores (buscarOcupacionVigente). Un UNIQUE simple sobre
     * acopiador_id bloquearía para siempre a un acopiador después de su primera ruta cerrada,
     * lo cual rompería la operación normal (un acopiador hace rutas día tras día).
     *
     * MySQL no soporta índices únicos parciales/condicionales de forma nativa, así que se usa
     * el truco estándar: una columna generada STORED que vale acopiador_id solo cuando
     * estado = 'EN_CURSO' (NULL en cualquier otro caso) con un UNIQUE sobre esa columna. MySQL
     * no considera duplicados los NULL en un índice único, así que cualquier cantidad de rutas
     * FINALIZADA del mismo acopiador coexisten sin conflicto; el índice solo se dispara cuando
     * hay dos filas EN_CURSO con el mismo acopiador. Verificado antes de esta migración: no hay
     * datos existentes que la violen (0 acopiadores con más de una ruta EN_CURSO).
     *
     * Rama aparte para MariaDB (producción, ver diagnóstico contra el respaldo del servidor):
     * esta MariaDB rechaza CUALQUIER función sobre una columna CHAR de largo fijo dentro de una
     * columna STORED — no es el CASE en sí (verificado a mano: hasta un CRC32(acopiador_id) sin
     * CASE falla con el mismo error 1901), es cualquier función tocando esa columna. acopiador_id
     * es char(36) (UUID), así que el truco de arriba no aplica tal cual. Ahí la columna generada
     * solo toca `estado` (varchar, sin la restricción) y la exclusividad real la da el UNIQUE
     * COMPUESTO (acopiador_id, vigente_marker): mismo principio de NULLs distintos, aplicado a
     * dos columnas en vez de una. No se toca la rama de MySQL de arriba (esta migración ya
     * corrió en la base de este equipo con esa rama — cambiar su resultado ahí violaría la regla
     * de "nunca editar una migración ya ejecutada"; ver README). La rama de MariaDB es código
     * nuevo, nunca ejecutado antes en ningún entorno, así que no hay nada que diverja.
     */
    private function esMaria(): bool
    {
        // isMaria() solo existe en la conexión MySQL/MariaDB — los tests corren en SQLite
        // (RefreshDatabase), que no la tiene.
        $conexion = DB::connection();

        return method_exists($conexion, 'isMaria') && $conexion->isMaria();
    }

    public function up(): void
    {
        if ($this->esMaria()) {
            Schema::table('rutas_acopio', function (Blueprint $table) {
                $table->boolean('vigente_marker')->nullable()
                    ->storedAs("CASE WHEN estado = 'EN_CURSO' THEN 1 ELSE NULL END");
            });

            Schema::table('rutas_acopio', function (Blueprint $table) {
                $table->unique(['acopiador_id', 'vigente_marker'], 'rutas_acopio_acopiador_vigente_unique');
            });

            return;
        }

        Schema::table('rutas_acopio', function (Blueprint $table) {
            $table->uuid('acopiador_id_vigente')
                ->nullable()
                ->storedAs("CASE WHEN estado = 'EN_CURSO' THEN acopiador_id ELSE NULL END")
                ->unique();
        });
    }

    public function down(): void
    {
        if ($this->esMaria()) {
            Schema::table('rutas_acopio', function (Blueprint $table) {
                $table->dropUnique('rutas_acopio_acopiador_vigente_unique');
                $table->dropColumn('vigente_marker');
            });

            return;
        }

        Schema::table('rutas_acopio', function (Blueprint $table) {
            $table->dropUnique(['acopiador_id_vigente']);
            $table->dropColumn('acopiador_id_vigente');
        });
    }
};
