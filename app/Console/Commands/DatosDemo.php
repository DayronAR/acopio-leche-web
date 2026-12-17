<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Acopiadores\GuardarAcopiador;
use App\Application\Calidad\RegistrarAnalisisCalidad;
use App\Application\CentrosAcopio\GuardarCentroAcopio;
use App\Application\Compras\RegistrarCompra;
use App\Application\Entregas\SubirEntregaDeCampo;
use App\Application\InsumosLacteos\CrearInsumoLacteo;
use App\Application\InsumosLacteos\RegistrarIngresoDesdeAcopio;
use App\Application\Inventario\RegistrarAjusteInventario;
use App\Application\Liquidaciones\GenerarLiquidacionesSemana;
use App\Application\Pagos\RegistrarPago;
use App\Application\PreciosTemporada\GuardarPrecioTemporada;
use App\Application\ProduccionDerivados\RegistrarProduccionDerivado;
use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Proveedores\GuardarProveedor;
use App\Application\Recetas\GuardarReceta;
use App\Application\Reclamos\RegistrarReclamo;
use App\Application\Reclamos\ResolverReclamo;
use App\Application\Reuniones\GuardarReunion;
use App\Application\Rutas\CerrarRuta;
use App\Application\Rutas\GuardarRutaAcopio;
use App\Application\Rutas\RegistrarAvanceRuta;
use App\Application\Usuarios\CrearUsuario;
use App\Application\Ventas\RegistrarVenta;
use App\Domain\Entrega;
use App\Domain\Enums\CalificacionProveedor;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\EstadoParada;
use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\TipoAjusteInventario;
use App\Domain\Enums\TipoCentroAcopio;
use App\Domain\Enums\TipoDocumentoCliente;
use App\Domain\Enums\TipoEvento;
use App\Domain\Enums\TipoReclamo;
use App\Domain\Enums\Turno;
use App\Domain\EstadoEntrega\NoRecogida;
use App\Domain\EstadoEntrega\Pendiente;
use App\Domain\Enums\UnidadMedida;
use App\Domain\Services\CicloSemanal;
use App\Domain\LecturaCalidad;
use App\Infrastructure\Persistence\Eloquent\Entrega as EntregaEloquent;
use App\Infrastructure\Persistence\Eloquent\MovimientoInsumo;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada;
use App\Infrastructure\Persistence\Eloquent\Proveedor as ProveedorEloquent;
use App\Infrastructure\Persistence\Eloquent\Usuario as UsuarioEloquent;
use Database\Seeders\RangoCalidadSeeder;
use Database\Seeders\SeriesComprobanteSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Llena el sistema con datos de DEMOSTRACIÓN para mostrarlo funcionando: centros, acopiadores y
 * 20 proveedores con sus cuentas, rutas de los últimos 8 días (cerradas) y de hoy (en curso, con los
 * dos primeros productores ya recogidos) con sus entregas, análisis de calidad (incluidos rechazos y una adulteración), liquidaciones de dos
 * semanas con los pagos de la anterior, reclamos, reuniones, insumos, compras, recetas con su
 * precio, producción, ventas y ajustes de inventario.
 *
 * Todo pasa por los mismos casos de uso que la web y la app (no se escriben filas a mano), así
 * que stock, kárdex, liquidaciones, sanciones y correlativos quedan consistentes. Solo corre con
 * el sistema vacío (sin proveedores); para empezar de nuevo, `acopio:vaciar-datos`. Necesita una
 * cuenta de administrador. Las cuentas nuevas salen con una contraseña temporal que se muestra
 * al final, una sola vez.
 */
class DatosDemo extends Command
{
    protected $signature = 'acopio:datos-demo {--forzar : No preguntar (solo para pruebas automáticas)}';

    protected $description = 'Llena todas las secciones con datos de demostración (unos 20 por sección)';

    private const NOMBRES = ['Rosa', 'Julio', 'Elsa', 'Marco', 'Juana', 'Teodoro', 'Lucía', 'Fermín', 'Carmen', 'Hilario', 'Sonia', 'Eusebio', 'Martha', 'Valentín', 'Nélida', 'Gregorio', 'Paulina', 'Saturnino', 'Rufina', 'Aurelio', 'Felícitas', 'Benito', 'Yolanda', 'Celestino'];

    private const APELLIDOS = ['Quispe', 'Mamani', 'Condori', 'Ticona', 'Apaza', 'Huanca', 'Choque', 'Cutipa', 'Larico', 'Vilca', 'Pari', 'Calla', 'Ccama', 'Flores', 'Coaquira', 'Machaca', 'Zapana', 'Roque'];

    private const SECTORES = ['Sector Norte', 'Sector Sur', 'Sector Este', 'Sector Oeste'];

    /** Centro de Huata (Puno) y desplazamiento aproximado de cada sector. */
    private const LAT = -15.6155;

    private const LON = -69.9765;

    private const DESPLAZAMIENTO = [[0.03, 0.0], [-0.03, 0.0], [0.0, 0.035], [0.0, -0.035]];

    /** @var list<array{rol: string, nombre: string, usuario: string, contrasena: string}> */
    private array $cuentas = [];

    private array $usados = [];

    public function handle(): int
    {
        if (ProveedorEloquent::query()->exists()) {
            $this->error('El sistema ya tiene proveedores: los datos de demostración solo se cargan con el sistema vacío. Corre primero `php artisan acopio:vaciar-datos`.');

            return self::FAILURE;
        }

        $admin = UsuarioEloquent::where('rol', RolUsuario::ADMINISTRADOR->value)->orderBy('created_at')->first();
        if ($admin === null) {
            $this->error('Falta una cuenta de administrador: créala con `php artisan usuarios:crear-admin`.');

            return self::FAILURE;
        }

        $this->warn('Se cargarán datos de DEMOSTRACIÓN (personas y cifras inventadas) en todas las secciones.');
        if (! $this->option('forzar') && $this->ask('Para confirmar escribe DEMO') !== 'DEMO') {
            $this->info('Cancelado: no se cargó nada.');

            return self::FAILURE;
        }

        mt_srand(2026);
        $this->callSilently('db:seed', ['--class' => RangoCalidadSeeder::class, '--force' => true]);
        $this->callSilently('db:seed', ['--class' => SeriesComprobanteSeeder::class, '--force' => true]);

        DB::transaction(function () use ($admin) {
            $hoy = new \DateTimeImmutable('today');

            $this->paso('Centros, acopiadores y proveedores');
            [$centros, $planta] = $this->centros();
            $acopiadores = $this->acopiadores($centros);
            $proveedores = $this->proveedores();
            $encargado = $this->cuenta(RolUsuario::ENCARGADO_PAGOS, 'Encargado de Pagos Demo', 'pagos.demo', null, null);
            $lacteos = $this->cuenta(RolUsuario::PRODUCTOR_LACTEOS, 'Productor de Lácteos Demo', 'lacteos.demo', null, null);

            $this->paso('Precio de temporada');
            if (! PrecioTemporada::whereDate('fecha_inicio', '<=', $hoy)->whereDate('fecha_fin', '>=', $hoy)->exists()) {
                app(GuardarPrecioTemporada::class)->ejecutar(null, 'Temporada 2026', new \DateTimeImmutable($hoy->format('Y').'-01-01'), new \DateTimeImmutable($hoy->format('Y').'-12-31'), 1.70, $admin->id);
            }

            $this->paso('Rutas y entregas (8 días + hoy)');
            $entregas = $this->rutasYEntregas($acopiadores, $proveedores, $hoy);

            $this->paso('Análisis de calidad');
            $this->analisis($entregas, $admin->id);

            $this->paso('Liquidaciones y pagos');
            $this->liquidacionesYPagos($hoy, $encargado);

            $this->paso('Reclamos');
            $this->reclamos($entregas, $proveedores, $admin->id, $hoy);

            $this->paso('Reuniones');
            $this->reuniones($hoy);

            $this->paso('Insumos, compras, recetas, producción, ventas e inventario');
            $insumos = $this->insumos($hoy, $admin->id);
            $productos = $this->recetasYProductos($insumos);
            $this->produccion($productos, $hoy, $lacteos);
            $this->ventas($productos, $hoy, $admin->id);
            $this->ajustes($insumos, $hoy, $admin->id);
        });

        $this->newLine();
        $this->info('Listo: datos de demostración cargados.');
        $this->warn('Cuentas creadas (anota las contraseñas: no se vuelven a mostrar; cada uno puede cambiarla en Perfil):');
        $this->table(['Rol', 'Nombre', 'Usuario', 'Contraseña temporal'], array_map(fn ($c) => array_values($c), $this->cuentas));

        return self::SUCCESS;
    }

    private function paso(string $texto): void
    {
        $this->line("→ {$texto}…");
    }

    private function nombre(): string
    {
        do {
            $n = self::NOMBRES[mt_rand(0, count(self::NOMBRES) - 1)].' '.self::APELLIDOS[mt_rand(0, count(self::APELLIDOS) - 1)].' '.self::APELLIDOS[mt_rand(0, count(self::APELLIDOS) - 1)];
        } while (isset($this->usados[$n]));
        $this->usados[$n] = true;

        return $n;
    }

    private function cuenta(RolUsuario $rol, string $nombre, string $usuario, ?string $acopiadorId, ?string $proveedorId): string
    {
        $base = $usuario;
        $i = 2;
        while (UsuarioEloquent::where('nombre_usuario', $usuario)->exists()) {
            $usuario = $base.$i++;
        }
        $creado = app(CrearUsuario::class)->ejecutar($usuario, $nombre, $rol, $acopiadorId, $proveedorId);
        $this->cuentas[] = ['rol' => $rol->etiqueta(), 'nombre' => $nombre, 'usuario' => $usuario, 'contrasena' => $creado->contrasenaTemporal];

        return $creado->usuario->id;
    }

    private function usuarioDe(string $nombre): string
    {
        return Str::of($nombre)->ascii()->lower()->explode(' ')->take(2)->implode('.');
    }

    /** @return array{0: list<string>, 1: string} ids de los centros de sector y de la planta */
    private function centros(): array
    {
        $guardar = app(GuardarCentroAcopio::class);
        $planta = $guardar->ejecutar(null, 'Planta EcoLácteos Huata', 'Huata, Puno', 12000, 8000, TipoCentroAcopio::PLANTA_PRINCIPAL, true, self::LAT, self::LON)->id;
        $centros = [];
        foreach (['Norte', 'Sur', 'Este', 'Oeste'] as $i => $zona) {
            [$dLat, $dLon] = self::DESPLAZAMIENTO[$i];
            $centros[] = $guardar->ejecutar(null, "Centro {$zona}", "Sector {$zona}, Huata", 2500, 1500, TipoCentroAcopio::CENTRO_SECTOR, true, self::LAT + $dLat, self::LON + $dLon)->id;
        }

        return [$centros, $planta];
    }

    /** @return list<array{id: string, centro: string, sector: string}> */
    private function acopiadores(array $centros): array
    {
        $lista = [];
        foreach (self::SECTORES as $i => $sector) {
            $nombre = $this->nombre();
            $acopiador = app(GuardarAcopiador::class)->ejecutar(null, $nombre, $centros[$i], $i % 2 === 0 ? 'Motocarga' : 'Turbón', [$sector]);
            $this->cuenta(RolUsuario::ACOPIADOR, $nombre, $this->usuarioDe($nombre), $acopiador->id, null);
            $lista[] = ['id' => $acopiador->id, 'centro' => $centros[$i], 'sector' => $sector];
        }

        return $lista;
    }

    /** @return array<string, list<array{id: string, usuario: string}>> por sector */
    private function proveedores(): array
    {
        $porSector = [];
        foreach (self::SECTORES as $i => $sector) {
            [$dLat, $dLon] = self::DESPLAZAMIENTO[$i];
            for ($k = 0; $k < 5; $k++) {
                $nombre = $this->nombre();
                $proveedor = app(GuardarProveedor::class)->ejecutar(
                    id: null,
                    nombre: $nombre,
                    documento: (string) mt_rand(40000000, 79999999),
                    telefono: '9'.mt_rand(10000000, 99999999),
                    sector: $sector,
                    entregaDirectaEnPlanta: false,
                    numeroVacas: mt_rand(3, 18),
                    calificacion: [CalificacionProveedor::A, CalificacionProveedor::A, CalificacionProveedor::B, CalificacionProveedor::C][mt_rand(0, 3)],
                    activo: true,
                    nombreUbicacionInicial: 'Casa',
                    latitudInicial: self::LAT + $dLat + (mt_rand(-60, 60) / 10000),
                    longitudInicial: self::LON + $dLon + (mt_rand(-60, 60) / 10000),
                    referenciaInicial: ['Frente a la capilla', 'Al lado del colegio', 'Pasando el puente', 'Casa de adobe con portón azul', 'Junto a la losa deportiva'][$k],
                );
                $usuario = $this->cuenta(RolUsuario::PRODUCTOR, $nombre, $this->usuarioDe($nombre), null, $proveedor->id);
                $porSector[$sector][] = ['id' => $proveedor->id, 'usuario' => $usuario];
            }
        }

        return $porSector;
    }

    /** @return list<array{id: string, proveedor: string, fecha: \DateTimeImmutable}> entregas aceptadas */
    private function rutasYEntregas(array $acopiadores, array $proveedores, \DateTimeImmutable $hoy): array
    {
        $entregas = [];
        foreach ($acopiadores as $acopiador) {
            $suyos = $proveedores[$acopiador['sector']];
            for ($d = 8; $d >= 0; $d--) {
                $fecha = $hoy->modify("-{$d} days");
                $ruta = app(GuardarRutaAcopio::class)->ejecutar(
                    null,
                    "Ruta {$acopiador['sector']} · ".$fecha->format('d/m'),
                    $acopiador['id'],
                    $acopiador['centro'],
                    $fecha,
                    array_map(fn ($p) => ['proveedorId' => $p['id'], 'ubicacionProveedorId' => null], $suyos),
                );
                // La de hoy queda en curso con solo los 2 primeros productores recogidos.
                $deHoy = $d === 0;
                $estados = [];
                $total = 0.0;
                foreach ($deHoy ? array_slice($suyos, 0, 2) : $suyos as $p) {
                    $noRecogio = ! $deHoy && mt_rand(1, 14) === 1;
                    $litros = $noRecogio ? 0.0 : round(mt_rand(80, 450) / 10, 1);
                    $id = (string) Str::uuid();
                    app(SubirEntregaDeCampo::class)->ejecutar(new Entrega(
                        id: $id,
                        proveedorId: $p['id'],
                        acopiadorId: $acopiador['id'],
                        centroAcopioId: $acopiador['centro'],
                        fecha: $fecha,
                        turno: Turno::MANANA,
                        volumenLitros: $litros,
                        estado: $noRecogio ? new NoRecogida('No había leche') : new Pendiente,
                        cantidadPorongos: 0,
                    ));
                    $estados[$p['id']] = $noRecogio ? EstadoParada::OMITIDO : EstadoParada::VISITADO;
                    $total += $litros;
                    if (! $noRecogio) {
                        $entregas[] = ['id' => $id, 'proveedor' => $p['id'], 'fecha' => $fecha];
                    }
                }
                app(RegistrarAvanceRuta::class)->ejecutar($ruta->id, $estados);
                if ($deHoy) {
                    continue;
                }
                app(CerrarRuta::class)->ejecutar($ruta->id, round(max(0, $total - mt_rand(0, 20) / 10), 1), $fecha->setTime(12, mt_rand(0, 59)));
            }
        }

        return $entregas;
    }

    private function analisis(array $entregas, string $tecnicoId): void
    {
        $registrar = app(RegistrarAnalisisCalidad::class);
        $elegidas = array_slice($this->barajar($entregas), 0, 26);
        foreach ($elegidas as $i => $e) {
            $grasa = $i < 3 ? 2.4 : mt_rand(330, 420) / 100; // 3 fuera de rango (grasa baja)
            $agua = $i === 3 ? 6.0 : 0.0; // 1 adulterada
            $registrar->ejecutar(
                entregaId: $e['id'],
                tecnicoId: $tecnicoId,
                fecha: $e['fecha']->setTime(10, mt_rand(0, 59)),
                lectura: new LecturaCalidad(
                    densidad: mt_rand(1029, 1033) / 1000,
                    grasa: $grasa,
                    proteina: mt_rand(300, 350) / 100,
                    lactosa: mt_rand(450, 490) / 100,
                    temperatura: mt_rand(40, 80) / 10,
                    ph: mt_rand(665, 675) / 100,
                    porcentajeAguaAnadida: $agua,
                ),
            );
        }
    }

    private function liquidacionesYPagos(\DateTimeImmutable $hoy, string $encargadoId): void
    {
        $anterior = CicloSemanal::inicioDeSemana($hoy->modify('-7 days'));
        $actual = CicloSemanal::inicioDeSemana($hoy);
        foreach (app(GenerarLiquidacionesSemana::class)->ejecutar($anterior) as $r) {
            if ($r->fueExitoso() && $r->liquidacion->montoFinal > 0) {
                app(RegistrarPago::class)->ejecutar(
                    liquidacionId: $r->liquidacion->id,
                    proveedorId: $r->proveedorId,
                    monto: $r->liquidacion->montoFinal,
                    encargadoId: $encargadoId,
                    fechaHora: min($r->liquidacion->fechaPago->setTime(9, mt_rand(0, 59)), new \DateTimeImmutable),
                    metodoPago: mt_rand(0, 3) === 0 ? 'DEPOSITO' : 'EFECTIVO',
                    notas: 'Pago semanal',
                );
            }
        }
        app(GenerarLiquidacionesSemana::class)->ejecutar($actual);
    }

    private function reclamos(array $entregas, array $proveedores, string $adminId, \DateTimeImmutable $hoy): void
    {
        $usuarioDe = [];
        foreach ($proveedores as $lista) {
            foreach ($lista as $p) {
                $usuarioDe[$p['id']] = $p['usuario'];
            }
        }
        $semana = CicloSemanal::inicioDeSemana($hoy);
        $candidatas = array_values(array_filter($entregas, fn ($e) => $e['fecha'] >= $semana
            && EntregaEloquent::whereKey($e['id'])->value('estado_tipo') === 'Aceptada'));
        $motivos = ['Entregué un porongo más y no lo anotaron.', 'El acopiador midió con apuro, eran más litros.', 'Medí en casa antes de entregar y me salía más.', 'Anotaron los litros de otro productor.'];
        foreach (array_slice($this->barajar($candidatas), 0, 10) as $i => $e) {
            $litros = (float) EntregaEloquent::whereKey($e['id'])->value('volumen_litros');
            $id = (string) Str::uuid();
            app(RegistrarReclamo::class)->ejecutar($id, $e['proveedor'], $usuarioDe[$e['proveedor']], TipoReclamo::LITROS, $e['id'], null, $litros + mt_rand(2, 8), $motivos[$i % 4], $e['fecha']->setTime(18, 0), null);
            if ($i >= 6) {
                app(ResolverReclamo::class)->ejecutar($id, $i === 6, $i === 6 ? 'Revisamos el ticket de planta: tiene razón, se corrigieron los litros.' : 'La medición de planta coincide con la de campo.', $adminId);
            }
        }
    }

    private function reuniones(\DateTimeImmutable $hoy): void
    {
        $temas = ['Buenas prácticas de ordeño', 'Higiene de porongos', 'Control de mastitis', 'Pagos y liquidaciones', 'Alimentación del ganado en sequía', 'Uso de la app para reclamos', 'Calidad: grasa y densidad', 'Vacunación del ganado', 'Precios de temporada', 'Organización por sectores'];
        foreach ($temas as $i => $tema) {
            app(GuardarReunion::class)->ejecutar(null, $i % 2 === 0 ? TipoEvento::CAPACITACION : TipoEvento::REUNION, $tema, $hoy->modify(($i * 4 - 20).' days'), 9 * 60, 11 * 60, $i % 3 === 0 ? 'Planta EcoLácteos Huata' : 'Local comunal de Huata');
        }
    }

    /** @return array<string, string> nombre => id */
    private function insumos(\DateTimeImmutable $hoy, string $adminId): array
    {
        $crear = app(CrearInsumoLacteo::class);
        $lista = [
            ['Leche cruda', UnidadMedida::LITRO, 1.70, 100, 600, OrigenIngresoInsumo::ACOPIO],
            ['Cuajo líquido', UnidadMedida::LITRO, 45.0, 1, 6, OrigenIngresoInsumo::COMPRA],
            ['Cloruro de calcio', UnidadMedida::KILOGRAMO, 12.0, 1, 8, OrigenIngresoInsumo::COMPRA],
            ['Sal', UnidadMedida::KILOGRAMO, 2.5, 5, 40, OrigenIngresoInsumo::COMPRA],
            ['Cultivo láctico', UnidadMedida::GRAMO, 0.9, 50, 400, OrigenIngresoInsumo::COMPRA],
            ['Azúcar', UnidadMedida::KILOGRAMO, 4.2, 5, 50, OrigenIngresoInsumo::COMPRA],
            ['Fresa', UnidadMedida::KILOGRAMO, 8.0, 2, 15, OrigenIngresoInsumo::COMPRA],
            ['Bicarbonato de sodio', UnidadMedida::GRAMO, 0.05, 100, 2000, OrigenIngresoInsumo::COMPRA],
            ['Envase de yogur 1 L', UnidadMedida::UNIDAD, 0.8, 20, 150, OrigenIngresoInsumo::COMPRA],
            ['Bolsa de queso', UnidadMedida::UNIDAD, 0.3, 30, 300, OrigenIngresoInsumo::COMPRA],
        ];
        $ids = [];
        foreach ($lista as [$nombre, $unidad, $precio, $minimo, $inicial, $origen]) {
            $ids[$nombre] = $crear->ejecutar($nombre, $unidad, $precio, $minimo, $inicial, $origen)->id;
        }
        // El stock inicial "entró" hace 30 días: así el kárdex queda en orden con las compras y la
        // producción de demostración, que tienen fechas pasadas.
        MovimientoInsumo::whereIn('insumo_id', $ids)->where('tipo', 'INGRESO')->update(['fecha' => $hoy->modify('-30 days')]);

        $comprables = array_values(array_diff(array_keys($ids), ['Leche cruda']));
        for ($i = 0; $i < 20; $i++) {
            $a = $comprables[$i % count($comprables)];
            $b = $comprables[($i + 3) % count($comprables)];
            app(RegistrarCompra::class)->ejecutar(
                sprintf('F001-%06d', 1200 + $i),
                [
                    ['insumoId' => $ids[$a], 'cantidad' => (float) mt_rand(2, 12), 'costoUnitario' => (float) DB::table('insumos_lacteos')->where('id', $ids[$a])->value('precio_por_unidad')],
                    ['insumoId' => $ids[$b], 'cantidad' => (float) mt_rand(2, 12), 'costoUnitario' => (float) DB::table('insumos_lacteos')->where('id', $ids[$b])->value('precio_por_unidad')],
                ],
                $hoy->modify('-'.(28 - $i).' days'),
                $adminId,
            );
        }
        for ($d = 25; $d >= 1; $d -= 3) {
            app(RegistrarIngresoDesdeAcopio::class)->ejecutar($ids['Leche cruda'], (float) mt_rand(150, 300), 1.70, $hoy->modify("-{$d} days")->setTime(14, 0), 'Leche del acopio del día');
        }

        return $ids;
    }

    /** @return array<string, string> nombre de receta => id del producto de venta */
    private function recetasYProductos(array $i): array
    {
        $recetas = [
            ['Queso fresco', CategoriaProductoDerivado::QUESO, [['Leche cruda', 5], ['Cuajo líquido', 0.005], ['Sal', 0.05], ['Bolsa de queso', 1]], 18.0, 16.0],
            ['Queso paria', CategoriaProductoDerivado::QUESO, [['Leche cruda', 6], ['Cuajo líquido', 0.006], ['Cloruro de calcio', 0.01], ['Sal', 0.06], ['Bolsa de queso', 1]], 24.0, 21.0],
            ['Queso andino', CategoriaProductoDerivado::QUESO, [['Leche cruda', 7], ['Cuajo líquido', 0.007], ['Cultivo láctico', 2], ['Sal', 0.07], ['Bolsa de queso', 1]], 30.0, 27.0],
            ['Yogur natural 1 L', CategoriaProductoDerivado::YOGUR, [['Leche cruda', 1.1], ['Cultivo láctico', 3], ['Azúcar', 0.08], ['Envase de yogur 1 L', 1]], 8.0, 7.0],
            ['Yogur de fresa 1 L', CategoriaProductoDerivado::YOGUR, [['Leche cruda', 1.1], ['Cultivo láctico', 3], ['Azúcar', 0.1], ['Fresa', 0.12], ['Envase de yogur 1 L', 1]], 9.5, 8.5],
            ['Mantequilla 250 g', CategoriaProductoDerivado::MANTEQUILLA, [['Leche cruda', 5], ['Sal', 0.005]], 9.0, 8.0],
            ['Manjar blanco 500 g', CategoriaProductoDerivado::OTRO, [['Leche cruda', 2], ['Azúcar', 0.4], ['Bicarbonato de sodio', 2]], 12.0, 10.5],
            ['Crema de leche 500 ml', CategoriaProductoDerivado::CREMA_DE_LECHE, [['Leche cruda', 4]], 10.0, 9.0],
        ];
        $productos = [];
        foreach ($recetas as [$nombre, $categoria, $ingredientes, $precio, $mayorista]) {
            $receta = app(GuardarReceta::class)->ejecutar(null, $nombre, $categoria, 30, 90, '2-6 °C', array_map(fn ($ing) => ['insumoId' => $i[$ing[0]], 'cantidad' => (float) $ing[1]], $ingredientes));
            $productos[$nombre] = ['receta' => $receta->id, 'producto' => app(GuardarProductoVenta::class)->ejecutar($receta->id, $precio, $mayorista, 6, TipoAfectacionIgv::GRAVADO)->id];
        }

        return $productos;
    }

    private function produccion(array $productos, \DateTimeImmutable $hoy, string $responsableId): void
    {
        $nombres = array_keys($productos);
        for ($n = 0; $n < 20; $n++) {
            $a = $nombres[$n % count($nombres)];
            $lineas = [['recetaId' => $productos[$a]['receta'], 'cantidadUnidades' => mt_rand(6, 14)]];
            if ($n % 3 === 0) {
                $b = $nombres[($n + 4) % count($nombres)];
                $lineas[] = ['recetaId' => $productos[$b]['receta'], 'cantidadUnidades' => mt_rand(4, 10)];
            }
            app(RegistrarProduccionDerivado::class)->ejecutar($lineas, sprintf('L-%s-%02d', $hoy->format('ym'), $n + 1), $hoy->modify('-'.(22 - $n).' days'), $responsableId, null);
        }
    }

    private function ventas(array $productos, \DateTimeImmutable $hoy, string $adminId): void
    {
        $ids = array_column($productos, 'producto');
        for ($n = 0; $n < 20; $n++) {
            $lineas = [];
            foreach (array_slice($this->barajar($ids), 0, mt_rand(1, 3)) as $productoId) {
                $lineas[] = ['productoVentaId' => $productoId, 'cantidad' => mt_rand(1, 3)];
            }
            $esFactura = $n % 5 === 0;
            app(RegistrarVenta::class)->ejecutar(
                tipoDocumentoCliente: $esFactura ? TipoDocumentoCliente::RUC : TipoDocumentoCliente::DNI,
                numeroDocumentoCliente: $esFactura ? '20'.mt_rand(100000000, 999999999) : (string) mt_rand(40000000, 79999999),
                nombreCliente: $esFactura ? ['Bodega San Juan S.A.C.', 'Minimarket El Altiplano E.I.R.L.', 'Restaurante Titicaca S.A.C.', 'Comercial Juliaca S.R.L.'][$n / 5] : $this->nombre(),
                direccionCliente: $esFactura ? 'Jr. Lima 123, Juliaca, San Román, Puno' : null,
                lineas: $lineas,
                fecha: $hoy->modify('-'.intdiv(19 - $n, 4).' days')->setTime(mt_rand(8, 17), mt_rand(0, 59)),
                usuarioId: $adminId,
            );
        }
    }

    private function ajustes(array $insumos, \DateTimeImmutable $hoy, string $adminId): void
    {
        $ajustar = app(RegistrarAjusteInventario::class);
        $ajustar->ejecutar($insumos['Fresa'], TipoAjusteInventario::VENCIMIENTO, -1.0, 'Fresa malograda', $adminId, $hoy->modify('-3 days'));
        $ajustar->ejecutar($insumos['Sal'], TipoAjusteInventario::MERMA, -0.5, 'Bolsa rota', $adminId, $hoy->modify('-2 days'));
        $ajustar->ejecutar($insumos['Envase de yogur 1 L'], TipoAjusteInventario::MERMA, -3.0, 'Envases dañados', $adminId, $hoy->modify('-1 days'));
    }

    /** Barajado reproducible (mt_rand con semilla fija), para que la demo salga igual cada vez. */
    private function barajar(array $lista): array
    {
        $lista = array_values($lista);
        for ($i = count($lista) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$lista[$i], $lista[$j]] = [$lista[$j], $lista[$i]];
        }

        return $lista;
    }
}
