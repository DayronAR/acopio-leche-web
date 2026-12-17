<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Application\Calidad\RegistrarAnalisisCalidad;
use App\Domain\Entrega as EntregaDominio;
use App\Domain\Enums\CalificacionProveedor;
use App\Domain\Enums\CriterioAnalisis;
use App\Domain\Enums\TipoCentroAcopio;
use App\Domain\Enums\Turno;
use App\Domain\EstadoEntrega\NoRecogida;
use App\Domain\EstadoEntrega\Pendiente;
use App\Domain\LecturaCalidad;
use App\Domain\Repositories\EntregaRepositorio;
use App\Domain\ValueObjects\Sector;
use App\Domain\ValueObjects\Vehiculo;
use App\Infrastructure\Persistence\Eloquent\Acopiador as AcopiadorEloquent;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio as CentroAcopioEloquent;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada as PrecioTemporadaEloquent;
use App\Infrastructure\Persistence\Eloquent\Proveedor as ProveedorEloquent;
use App\Infrastructure\Persistence\Eloquent\Usuario as UsuarioEloquent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * NO se ejecuta con `php artisan db:seed` por defecto (ver DatabaseSeeder): necesita que ya
 * exista al menos una cuenta de usuario (`php artisan usuarios:crear-admin`) para usarla como
 * técnico/encargado. Ejecutar aparte con:
 *
 *   php artisan db:seed --class=DemoOperacionSeeder
 *
 * Crea entregas y análisis de calidad de ejemplo de las últimas dos semanas, pasando por el
 * caso de uso real RegistrarAnalisisCalidad — no inventa resultados a mano — para poder ver
 * funcionando el rechazo automático, las sanciones por adulteración y las liquidaciones con
 * datos reales, mientras no exista la sincronización con la app móvil.
 */
class DemoOperacionSeeder extends Seeder
{
    public function __construct(
        private readonly EntregaRepositorio $entregas,
        private readonly RegistrarAnalisisCalidad $registrarAnalisis,
    ) {}

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('DemoOperacionSeeder no puede ejecutarse en producción (APP_ENV=production): crea entregas, análisis y sanciones de demostración, no datos reales.');

            return;
        }

        $tecnico = UsuarioEloquent::first();

        if ($tecnico === null) {
            $this->command->error('Crea primero una cuenta con `php artisan usuarios:crear-admin` antes de sembrar datos de demostración.');

            return;
        }

        $anio = (int) now()->format('Y');
        PrecioTemporadaEloquent::firstOrCreate(
            ['nombre_temporada' => "Precio de referencia {$anio}"],
            [
                'id' => (string) Str::uuid(),
                'fecha_inicio' => "{$anio}-01-01",
                'fecha_fin' => "{$anio}-12-31",
                'precio_por_litro' => 1.70,
            ],
        );

        $centroSector = CentroAcopioEloquent::where('tipo_centro', TipoCentroAcopio::CENTRO_SECTOR)->first();

        if ($centroSector === null) {
            $this->command->error('Ejecuta primero CentroAcopioSeeder (php artisan db:seed) para tener un centro de sector.');

            return;
        }

        $acopiador = AcopiadorEloquent::firstOrCreate(
            ['nombre' => 'Demo Acopiador'],
            [
                'id' => (string) Str::uuid(),
                'centro_acopio_id' => $centroSector->id,
                'vehiculo' => Vehiculo::MOTOCARGA,
                'sectores_asignados' => [Sector::NORTE],
            ],
        );

        $proveedores = [];
        foreach (['Rosa Quispe Mamani', 'Julio Mamani Ticona', 'Elsa Condori Apaza'] as $i => $nombre) {
            $proveedores[] = ProveedorEloquent::firstOrCreate(
                ['documento' => sprintf('DEMO-%03d', $i)],
                [
                    'id' => (string) Str::uuid(),
                    'nombre' => $nombre,
                    'telefono' => '999999999',
                    'sector' => Sector::NORTE,
                    'entrega_directa_en_planta' => false,
                    'numero_vacas' => 5 + $i,
                    'calificacion' => CalificacionProveedor::A,
                    'activo' => true,
                ],
            );
        }

        $hoy = Carbon::today();

        foreach ($proveedores as $indice => $proveedor) {
            $seDioSancionDeEjemplo = false;

            for ($diasAtras = 13; $diasAtras >= 0; $diasAtras--) {
                $fechaCarbon = $hoy->copy()->subDays($diasAtras);
                $escenario = ($diasAtras + $indice) % 10;

                // Simula que no todos los proveedores entregan todos los días.
                if ($escenario === 3) {
                    continue;
                }

                $fecha = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $fechaCarbon->format('Y-m-d').' 07:30:00');
                $entregaId = (string) Str::uuid();
                $volumen = 30.0 + ($indice * 5);

                if ($escenario === 5) {
                    $this->entregas->guardar(new EntregaDominio(
                        id: $entregaId,
                        proveedorId: $proveedor->id,
                        acopiadorId: $acopiador->id,
                        centroAcopioId: $centroSector->id,
                        fecha: $fecha,
                        turno: Turno::MANANA,
                        volumenLitros: 0.0,
                        estado: new NoRecogida('No había leche / Sin producción'),
                        cantidadPorongos: 0,
                    ));

                    continue;
                }

                $this->entregas->guardar(new EntregaDominio(
                    id: $entregaId,
                    proveedorId: $proveedor->id,
                    acopiadorId: $acopiador->id,
                    centroAcopioId: $centroSector->id,
                    fecha: $fecha,
                    turno: Turno::MANANA,
                    volumenLitros: $volumen,
                    estado: new Pendiente,
                    cantidadPorongos: 2,
                ));

                $lectura = match (true) {
                    $escenario === 7 => new LecturaCalidad(
                        densidad: 1.030, grasa: 2.0, proteina: 3.2, lactosa: 4.5,
                        temperatura: 5.0, ph: 6.7, porcentajeAguaAnadida: 0.0,
                    ),
                    $escenario === 9 && ! $seDioSancionDeEjemplo => new LecturaCalidad(
                        densidad: 1.030, grasa: 3.5, proteina: 3.2, lactosa: 4.5,
                        temperatura: 5.0, ph: 6.7, porcentajeAguaAnadida: 2.5,
                    ),
                    default => new LecturaCalidad(
                        densidad: 1.031, grasa: 3.8, proteina: 3.3, lactosa: 4.6,
                        temperatura: 4.0, ph: 6.7, porcentajeAguaAnadida: 0.0,
                    ),
                };

                if ($escenario === 9 && ! $seDioSancionDeEjemplo) {
                    $seDioSancionDeEjemplo = true;
                }

                $this->registrarAnalisis->ejecutar(
                    entregaId: $entregaId,
                    tecnicoId: $tecnico->id,
                    fecha: $fecha,
                    lectura: $lectura,
                    criterioSeleccion: CriterioAnalisis::ALEATORIO,
                );
            }
        }

        $this->command->info('Datos de demostración creados: entregas, análisis de calidad y sanciones de ejemplo (últimas 2 semanas).');
    }
}
