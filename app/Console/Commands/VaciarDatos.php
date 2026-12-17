<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Enums\RolUsuario;
use App\Support\GeneracionDatos;
use Database\Seeders\RangoCalidadSeeder;
use Database\Seeders\SeriesComprobanteSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Deja el sistema en blanco para empezar a usarlo de verdad: borra TODOS los datos (padrón,
 * rutas, entregas, calidad, liquidaciones, pagos, recetas, insumos, producción, compras, ventas,
 * reclamos, reuniones, precios…) y conserva solo las cuentas de Administrador, Encargado de pagos
 * y Productor de lácteos. Las de acopiadores y productores se borran porque dependen de su ficha;
 * se vuelven a crear con el padrón. Al final repone la configuración mínima (rangos de calidad y
 * series B001/F001 desde 1) para que la calidad y las ventas funcionen, y renueva la generación
 * de los datos para que cada celular borre su copia vieja solo (ver AgregarGeneracionDatos).
 *
 * No se puede deshacer: hacer un respaldo antes. Pide escribir BORRAR para confirmar.
 */
class VaciarDatos extends Command
{
    protected $signature = 'acopio:vaciar-datos {--forzar : No preguntar (solo para pruebas automáticas)}';

    protected $description = 'Borra todos los datos y deja solo las cuentas de administración';

    /** Tablas del sistema de Laravel que no son datos del acopio. */
    private const SE_QUEDAN = ['migrations', 'users', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sessions', 'password_reset_tokens', 'personal_access_tokens', 'estado_sistema'];

    private const ROLES_QUE_SE_QUEDAN = [RolUsuario::ADMINISTRADOR, RolUsuario::ENCARGADO_PAGOS, RolUsuario::PRODUCTOR_LACTEOS];

    public function handle(): int
    {
        $tablas = array_values(array_filter(
            array_map(fn ($t) => is_array($t) ? $t['name'] : $t, Schema::getTableListing(schemaQualified: false)),
            fn (string $t) => ! in_array($t, self::SE_QUEDAN, true),
        ));
        $rolesQueQuedan = array_map(fn (RolUsuario $r) => $r->value, self::ROLES_QUE_SE_QUEDAN);
        $cuentasABorrar = DB::table('users')->whereNotIn('rol', $rolesQueQuedan)->count();

        $this->warn('Se borrará todo esto (no se puede deshacer):');
        $this->table(['Tabla', 'Registros'], array_map(fn ($t) => [$t, DB::table($t)->count()], $tablas));
        $this->line("Cuentas de acopiadores y productores que se borran: {$cuentasABorrar}");
        $this->line('Se quedan: '.DB::table('users')->whereIn('rol', $rolesQueQuedan)->count().' cuenta(s) de administración.');

        if (! $this->option('forzar') && $this->ask('Para confirmar escribe BORRAR') !== 'BORRAR') {
            $this->info('Cancelado: no se borró nada.');

            return self::FAILURE;
        }

        Schema::disableForeignKeyConstraints();
        try {
            $ids = DB::table('users')->whereNotIn('rol', $rolesQueQuedan)->pluck('id');
            DB::table('personal_access_tokens')->whereIn('tokenable_id', $ids)->delete();
            DB::table('sessions')->whereIn('user_id', $ids)->delete();
            DB::table('users')->whereIn('id', $ids)->delete();
            DB::table('users')->update(['acopiador_id' => null, 'proveedor_id' => null]);

            foreach ($tablas as $tabla) {
                DB::table($tabla)->delete();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        // Fotos de los reclamos (ya no tienen reclamo).
        Storage::disk('local')->deleteDirectory('reclamos');

        $this->call('db:seed', ['--class' => RangoCalidadSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => SeriesComprobanteSeeder::class, '--force' => true]);
        $this->call('cache:clear');
        // Los celulares ven la generación nueva y borran su copia local en su próxima conexión.
        GeneracionDatos::renovar();

        $this->info('Listo: el sistema quedó en blanco con las cuentas de administración.');

        return self::SUCCESS;
    }
}
