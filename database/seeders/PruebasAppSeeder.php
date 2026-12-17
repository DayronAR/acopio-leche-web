<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Enums\CalificacionProveedor;
use App\Domain\Enums\EstadoParada;
use App\Domain\Enums\EstadoRuta;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoCentroAcopio;
use App\Domain\ValueObjects\Sector;
use App\Domain\ValueObjects\Vehiculo;
use App\Infrastructure\Persistence\Eloquent\Acopiador as AcopiadorEloquent;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio as CentroAcopioEloquent;
use App\Infrastructure\Persistence\Eloquent\ParadaRuta as ParadaRutaEloquent;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada as PrecioTemporadaEloquent;
use App\Infrastructure\Persistence\Eloquent\Proveedor as ProveedorEloquent;
use App\Infrastructure\Persistence\Eloquent\RangoCalidad as RangoCalidadEloquent;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio as RutaAcopioEloquent;
use App\Infrastructure\Persistence\Eloquent\UbicacionProveedor as UbicacionProveedorEloquent;
use App\Infrastructure\Persistence\Eloquent\Usuario as UsuarioEloquent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Datos de PRUEBA para probar la app móvil contra el backend LOCAL (nunca en producción): un
 * acopiador con su ficha, un administrador, un productor, cuatro proveedores con ubicación y la
 * ruta de HOY con sus paradas. No se ejecuta con `php artisan db:seed`; aparte, y de nuevo cada
 * día que se quiera una ruta para ese día:
 *
 *   php artisan db:seed --class=PruebasAppSeeder
 *
 * Es idempotente: se puede correr las veces que haga falta. Cada corrida restablece las
 * contraseñas de abajo, desbloquea las cuentas y deja la ruta de hoy con todas sus paradas
 * PENDIENTE (las entregas ya registradas se conservan). Todo lo que crea lleva "Prueba" en el
 * nombre o "PRUEBA-" en el documento, para reconocerlo y borrarlo.
 *
 * Cuentas (solo para el backend local):
 *   prueba.acopiador / CLAVE_ACOPIADOR  (rol ACOPIADOR)
 *   prueba.admin     / CLAVE_ADMIN      (rol ADMINISTRADOR)
 *   prueba.productor / CLAVE_PRODUCTOR  (rol PRODUCTOR, del proveedor "Prueba Rosa Quispe")
 *   prueba.pagos     / CLAVE_PAGOS      (rol ENCARGADO_PAGOS)
 */
class PruebasAppSeeder extends Seeder
{
    public const string CLAVE_ACOPIADOR = 'Prueba-GoCDhTBPIE';

    public const string CLAVE_ADMIN = 'Prueba-6mE7LFpoJQ';

    public const string CLAVE_PAGOS = 'Prueba-yLVYKhvxfn';

    public const string CLAVE_PRODUCTOR = 'Prueba-cpEIFLJ6tl';

    /** Nombre, sector, vacas, coordenadas cerca de Huata. */
    private const array PROVEEDORES = [
        ['Prueba Rosa Quispe', Sector::NORTE, 8, -15.6151, -69.9713],
        ['Prueba Julio Mamani', Sector::NORTE, 5, -15.6187, -69.9652],
        ['Prueba Elsa Condori', Sector::NORTE, 12, -15.6224, -69.9590],
        ['Prueba Marco Ticona', Sector::NORTE, 6, -15.6262, -69.9541],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('PruebasAppSeeder no puede ejecutarse en producción: crea cuentas y datos de prueba.');

            return;
        }

        DB::transaction(function () {
            if (RangoCalidadEloquent::count() === 0) {
                $this->call(RangoCalidadSeeder::class);
            }

            $anio = (int) now()->format('Y');
            PrecioTemporadaEloquent::firstOrCreate(
                ['nombre_temporada' => "Prueba precio {$anio}"],
                ['fecha_inicio' => "{$anio}-01-01", 'fecha_fin' => "{$anio}-12-31", 'precio_por_litro' => 1.70],
            );

            $centro = CentroAcopioEloquent::firstOrCreate(
                ['nombre' => 'Centro Prueba Huata'],
                [
                    'ubicacion' => 'Huata (datos de prueba)',
                    'capacidad_litros_dia' => 3000,
                    'capacidad_tanque_litros' => 1500,
                    'tipo_centro' => TipoCentroAcopio::CENTRO_SECTOR,
                    'activo' => true,
                    'latitud' => -15.6120,
                    'longitud' => -69.9760,
                ],
            );

            $acopiador = AcopiadorEloquent::firstOrCreate(
                ['nombre' => 'Prueba Acopiador'],
                [
                    'centro_acopio_id' => $centro->id,
                    'vehiculo' => Vehiculo::MOTOCARGA,
                    'sectores_asignados' => [Sector::NORTE],
                ],
            );

            $proveedores = [];
            foreach (self::PROVEEDORES as $i => [$nombre, $sector, $vacas, $lat, $lng]) {
                $proveedor = ProveedorEloquent::withTrashed()->firstOrCreate(
                    ['documento' => sprintf('PRUEBA-%03d', $i + 1)],
                    [
                        'nombre' => $nombre,
                        'telefono' => '900000000',
                        'sector' => $sector,
                        'entrega_directa_en_planta' => false,
                        'numero_vacas' => $vacas,
                        'calificacion' => CalificacionProveedor::A,
                        'activo' => true,
                    ],
                );
                if ($proveedor->trashed()) {
                    $proveedor->restore();
                }
                UbicacionProveedorEloquent::firstOrCreate(
                    ['proveedor_id' => $proveedor->id, 'actual' => true],
                    ['nombre' => 'Establo principal', 'latitud' => $lat, 'longitud' => $lng, 'referencia' => 'Dato de prueba', 'activa' => true],
                );
                $proveedores[] = $proveedor;
            }

            $this->cuenta('prueba.acopiador', self::CLAVE_ACOPIADOR, RolUsuario::ACOPIADOR, 'Acopiador de Prueba', acopiadorId: $acopiador->id);
            $this->cuenta('prueba.admin', self::CLAVE_ADMIN, RolUsuario::ADMINISTRADOR, 'Administrador de Prueba');
            $this->cuenta('prueba.pagos', self::CLAVE_PAGOS, RolUsuario::ENCARGADO_PAGOS, 'Encargado de Pagos de Prueba');
            $this->cuenta('prueba.productor', self::CLAVE_PRODUCTOR, RolUsuario::PRODUCTOR, 'Prueba Rosa Quispe', proveedorId: $proveedores[0]->id);

            $this->rutaDeHoy($acopiador, $centro, $proveedores);
        });

        $this->command->info('Datos de prueba listos: cuentas prueba.acopiador / prueba.admin / prueba.productor / prueba.pagos y la ruta de hoy con 4 paradas.');
    }

    private function cuenta(string $usuario, string $clave, RolUsuario $rol, string $nombre, ?string $acopiadorId = null, ?string $proveedorId = null): void
    {
        $modelo = UsuarioEloquent::firstOrNew(['nombre_usuario' => $usuario]);
        $modelo->fill([
            'password' => $clave,
            'rol' => $rol,
            'nombre_completo' => $nombre,
            'acopiador_id' => $acopiadorId,
            'proveedor_id' => $proveedorId,
        ]);
        $modelo->intentos_fallidos = 0;
        $modelo->ultimo_intento_fallido_en = null;
        $modelo->save();
    }

    /** @param list<ProveedorEloquent> $proveedores */
    private function rutaDeHoy(AcopiadorEloquent $acopiador, CentroAcopioEloquent $centro, array $proveedores): void
    {
        $hoy = Carbon::today()->toDateString();

        // Un acopiador tiene a lo sumo una ruta EN_CURSO (índice único): la de un día anterior se cierra.
        RutaAcopioEloquent::where('acopiador_id', $acopiador->id)
            ->where('estado', EstadoRuta::EN_CURSO->value)
            ->whereDate('fecha', '<>', $hoy)
            ->update(['estado' => EstadoRuta::FINALIZADA->value, 'volumen_descargado_litros' => 0, 'fecha_hora_cierre' => now()]);

        $ruta = RutaAcopioEloquent::where('acopiador_id', $acopiador->id)->whereDate('fecha', $hoy)->first()
            ?? new RutaAcopioEloquent(['acopiador_id' => $acopiador->id, 'fecha' => $hoy]);
        $ruta->fill([
            'nombre' => 'Ruta de prueba Huata Norte',
            'centro_sector_id' => $centro->id,
            'estado' => EstadoRuta::EN_CURSO,
            'volumen_descargado_litros' => null,
            'fecha_hora_cierre' => null,
        ]);
        $ruta->save();
        $ruta->touch();

        ParadaRutaEloquent::where('ruta_acopio_id', $ruta->id)->delete();
        foreach ($proveedores as $i => $proveedor) {
            ParadaRutaEloquent::create([
                'ruta_acopio_id' => $ruta->id,
                'orden' => $i + 1,
                'proveedor_id' => $proveedor->id,
                'estado_parada' => EstadoParada::PENDIENTE,
                'ubicacion_proveedor_id' => UbicacionProveedorEloquent::where('proveedor_id', $proveedor->id)->where('actual', true)->value('id'),
            ]);
        }
    }
}
