<?php

declare(strict_types=1);

namespace Tests\Feature\Pantallas;

use App\Application\Calidad\RegistrarAnalisisCalidad;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Entrega as EntregaDominio;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\CriterioAnalisis;
use App\Domain\Enums\ParametroCalidad;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoCentroAcopio;
use App\Domain\Enums\TipoEvento;
use App\Domain\Enums\Turno;
use App\Domain\Enums\UnidadMedida;
use App\Domain\EstadoEntrega\Pendiente;
use App\Domain\LecturaCalidad;
use App\Domain\Repositories\EntregaRepositorio;
use App\Domain\ValueObjects\Sector;
use App\Domain\ValueObjects\Vehiculo;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Liquidacion;
use App\Infrastructure\Persistence\Eloquent\MovimientoInsumo;
use App\Infrastructure\Persistence\Eloquent\PagoEntrega;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada;
use App\Infrastructure\Persistence\Eloquent\ProduccionDerivado;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\Receta;
use App\Infrastructure\Persistence\Eloquent\Reunion;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Acopiadores\Index as AcopiadoresIndex;
use App\Livewire\Auditoria\Index as AuditoriaIndex;
use App\Livewire\Auth\Login;
use App\Livewire\Calidad\Index as CalidadIndex;
use App\Livewire\Calidad\RangosCalidad;
use App\Livewire\CentrosAcopio\Index as CentrosAcopioIndex;
use App\Livewire\Compras\Index as ComprasIndex;
use App\Livewire\Dashboard;
use App\Livewire\Entregas\Index as EntregasIndex;
use App\Livewire\InsumosLacteos\Index as InsumosIndex;
use App\Livewire\Liquidaciones\Index as LiquidacionesIndex;
use App\Livewire\Pagos\Index as PagosIndex;
use App\Livewire\PreciosTemporada\Index as PreciosTemporadaIndex;
use App\Livewire\ProduccionDerivados\Index as ProduccionDerivadosIndex;
use App\Livewire\Proveedores\Ficha as ProveedorFicha;
use App\Livewire\Proveedores\Index as ProveedoresIndex;
use App\Livewire\Recetas\Ficha as RecetaFicha;
use App\Livewire\Recetas\Index as RecetasIndex;
use App\Livewire\Reportes\Index as ReportesIndex;
use App\Livewire\Reuniones\Index as ReunionesIndex;
use App\Livewire\Rutas\Index as RutasIndex;
use App\Livewire\Usuarios\Index as UsuariosIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Recorrido pantalla por pantalla (entrar, listar, crear, editar, eliminar) pedido tras la
 * revisión de esquema. Cada método cubre una sección del menú; el nombre del test es el
 * nombre de la pantalla tal como aparece en el reporte final.
 */
class RecorridoCompletoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
    }

    private function encargadoPagos(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ENCARGADO_PAGOS]);
    }

    private function productorLacteos(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::PRODUCTOR_LACTEOS]);
    }

    // ---------------------------------------------------------------- Auth / Dashboard

    public function test_login(): void
    {
        Usuario::factory()->create(['nombre_usuario' => 'jefe', 'password' => 'clave-valida']);

        Livewire::test(Login::class)
            ->set('nombreUsuario', 'jefe')
            ->set('password', 'clave-valida')
            ->call('iniciarSesion')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }

    public function test_login_rechaza_credenciales_invalidas(): void
    {
        Usuario::factory()->create(['nombre_usuario' => 'jefe', 'password' => 'clave-valida']);

        Livewire::test(Login::class)
            ->set('nombreUsuario', 'jefe')
            ->set('password', 'incorrecta')
            ->call('iniciarSesion')
            ->assertHasErrors('password');

        $this->assertGuest();
    }

    public function test_dashboard(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('dashboard'))->assertOk();
        Livewire::test(Dashboard::class)->assertOk();
    }

    // ---------------------------------------------------------------- Usuarios

    public function test_usuarios_listar_crear_editar(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->get(route('usuarios.index'))->assertOk();
        $this->get(route('usuarios.crear'))->assertRedirect(route('usuarios.index', ['crear' => 1]));

        $centro = CentroAcopio::factory()->create();

        Livewire::test(UsuariosIndex::class)
            ->call('nuevo')
            ->set('nombreCompleto', 'Pedro Chambi Quispe')
            ->set('nombreUsuario', 'pchambi')
            ->set('rol', RolUsuario::ACOPIADOR->value)
            ->set('acopiadorId', UsuariosIndex::FICHA_NUEVA)
            ->set('fichaCentroAcopioId', $centro->id)
            ->set('fichaVehiculo', Vehiculo::MOTOCARGA)
            ->set('fichaSectores', [Sector::NORTE])
            ->call('guardar')
            ->assertHasNoErrors();

        $usuario = Usuario::where('nombre_usuario', 'pchambi')->firstOrFail();

        $this->get(route('usuarios.editar', $usuario->id))
            ->assertRedirect(route('usuarios.index', ['editar' => $usuario->id]));

        Livewire::test(UsuariosIndex::class)
            ->call('editar', $usuario->id)
            ->set('nombreCompleto', 'Pedro Chambi Q.')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('Pedro Chambi Q.', $usuario->refresh()->nombre_completo);

        Livewire::test(UsuariosIndex::class)
            ->call('restablecer', $usuario->id)
            ->assertHasNoErrors();
    }

    // ---------------------------------------------------------------- Acopiadores

    public function test_acopiadores_listar_crear_editar(): void
    {
        $this->actingAs($this->admin());
        $centro = CentroAcopio::factory()->create(['nombre' => 'Centro Prueba']);

        $this->get(route('acopiadores.index'))->assertOk();
        // Las rutas antiguas ya no son pantallas propias: redirigen al listado con el modal
        // abierto (ver App\Livewire\Acopiadores\Index).
        $this->get(route('acopiadores.crear'))->assertRedirect(route('acopiadores.index', ['crear' => 1]));

        Livewire::test(AcopiadoresIndex::class)
            ->call('nuevo')
            ->set('nombre', 'Julio Mamani')
            ->set('centroAcopioId', $centro->id)
            ->set('vehiculo', Vehiculo::TURBON)
            ->set('sectoresAsignados', [Sector::SUR])
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $acopiador = Acopiador::where('nombre', 'Julio Mamani')->firstOrFail();

        $this->get(route('acopiadores.editar', $acopiador->id))
            ->assertRedirect(route('acopiadores.index', ['editar' => $acopiador->id]));

        Livewire::test(AcopiadoresIndex::class)
            ->call('editar', $acopiador->id)
            ->set('vehiculo', Vehiculo::MOTOCARGA)
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame(Vehiculo::MOTOCARGA, $acopiador->refresh()->vehiculo);

        Livewire::test(AcopiadoresIndex::class)->assertSee('Julio Mamani');
    }

    // ---------------------------------------------------------------- Centros de acopio

    public function test_centros_acopio_listar_crear_editar_cambiar_estado(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('centros-acopio.index'))->assertOk();
        $this->get(route('centros-acopio.crear'))->assertRedirect(route('centros-acopio.index', ['crear' => 1]));

        Livewire::test(CentrosAcopioIndex::class)
            ->call('nuevo')
            ->set('nombre', 'Centro Nuevo')
            ->set('ubicacion', 'Distrito de Huata')
            ->set('capacidadLitrosDia', '1000')
            ->set('capacidadTanqueLitros', '1500')
            ->set('tipoCentro', TipoCentroAcopio::CENTRO_SECTOR->value)
            ->call('guardar')
            ->assertHasNoErrors();

        $centro = CentroAcopio::where('nombre', 'Centro Nuevo')->firstOrFail();

        $this->get(route('centros-acopio.editar', $centro->id))
            ->assertRedirect(route('centros-acopio.index', ['editar' => $centro->id]));

        Livewire::test(CentrosAcopioIndex::class)
            ->call('editar', $centro->id)
            ->set('ubicacion', 'Distrito de Huata (actualizado)')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('Distrito de Huata (actualizado)', $centro->refresh()->ubicacion);

        // No hay "eliminar" para centros: la baja es un cambio de estado (activo/inactivo).
        Livewire::test(CentrosAcopioIndex::class)
            ->call('cambiarEstado', $centro->id, false)
            ->assertHasNoErrors();

        $this->assertFalse($centro->refresh()->activo);
    }

    // ---------------------------------------------------------------- Proveedores

    public function test_proveedores_listar_crear_editar_ficha_cambiar_estado(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('proveedores.index'))->assertOk();
        $this->get(route('proveedores.crear'))->assertRedirect(route('proveedores.index', ['crear' => 1]));

        Livewire::test(ProveedoresIndex::class)
            ->call('nuevo')
            ->set('nombre', 'Rosa Quispe Mamani')
            ->set('documento', '87654321')
            ->set('telefono', '71234567')
            ->set('sector', Sector::NORTE)
            ->set('numeroVacas', '4')
            ->set('latitudInicial', -15.75)
            ->set('longitudInicial', -69.95)
            ->call('guardar')
            ->assertHasNoErrors();

        $proveedor = Proveedor::where('documento', '87654321')->firstOrFail();

        $this->get(route('proveedores.editar', $proveedor->id))
            ->assertRedirect(route('proveedores.index', ['editar' => $proveedor->id]));

        Livewire::test(ProveedoresIndex::class)
            ->call('editar', $proveedor->id)
            ->set('telefono', '70000000')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('70000000', $proveedor->refresh()->telefono);

        $this->get(route('proveedores.ficha', $proveedor->id))->assertOk();
        Livewire::test(ProveedorFicha::class, ['proveedor' => $proveedor->id])->assertOk();

        // No hay "eliminar": la baja de padrón es cambiarEstado(activo=false) (RN-11/RN-12).
        Livewire::test(ProveedoresIndex::class)
            ->call('cambiarEstado', $proveedor->id, false)
            ->assertHasNoErrors();

        $this->assertFalse($proveedor->refresh()->activo);
    }

    // ---------------------------------------------------------------- Entregas (solo consulta)

    public function test_entregas_listar(): void
    {
        $this->actingAs($this->admin());
        $this->sembrarEntregaAceptada();

        $this->get(route('entregas.index'))->assertOk();
        Livewire::test(EntregasIndex::class)->assertOk();
    }

    // ---------------------------------------------------------------- Calidad

    public function test_calidad_alertas_y_rangos(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('calidad.index'))->assertOk();
        Livewire::test(CalidadIndex::class)->assertOk();

        $this->get(route('rangos-calidad.index'))->assertOk();

        Livewire::test(RangosCalidad::class)
            ->set('filas.'.ParametroCalidad::DENSIDAD->value.'.rangoMin', '1.028')
            ->set('filas.'.ParametroCalidad::DENSIDAD->value.'.rangoMax', '1.034')
            ->set('filas.'.ParametroCalidad::GRASA->value.'.rangoMin', '3.0')
            ->set('filas.'.ParametroCalidad::GRASA->value.'.rangoMax', '6.0')
            ->set('filas.'.ParametroCalidad::PROTEINA->value.'.rangoMin', '2.9')
            ->set('filas.'.ParametroCalidad::PROTEINA->value.'.rangoMax', '3.8')
            ->set('filas.'.ParametroCalidad::LACTOSA->value.'.rangoMin', '4.0')
            ->set('filas.'.ParametroCalidad::LACTOSA->value.'.rangoMax', '5.0')
            ->set('filas.'.ParametroCalidad::TEMPERATURA->value.'.rangoMin', '0.0')
            ->set('filas.'.ParametroCalidad::TEMPERATURA->value.'.rangoMax', '10.0')
            ->set('filas.'.ParametroCalidad::PH->value.'.rangoMin', '6.6')
            ->set('filas.'.ParametroCalidad::PH->value.'.rangoMax', '6.8')
            ->call('guardar')
            ->assertHasNoErrors();
    }

    // ---------------------------------------------------------------- Rutas

    public function test_rutas_listar_crear_editar_cerrar(): void
    {
        $this->actingAs($this->admin());
        $centro = CentroAcopio::factory()->create(['tipo_centro' => TipoCentroAcopio::CENTRO_SECTOR]);
        $acopiador = Acopiador::factory()->create(['centro_acopio_id' => $centro->id]);
        $proveedor = Proveedor::factory()->create(['activo' => true]);

        $this->get(route('rutas.index'))->assertOk();
        $this->get(route('rutas.crear'))->assertRedirect(route('rutas.index', ['crear' => 1]));

        Livewire::test(RutasIndex::class)
            ->call('nuevo')
            ->set('nombre', 'Ruta Norte')
            ->set('acopiadorId', $acopiador->id)
            ->set('centroSectorId', $centro->id)
            ->set('fecha', now()->format('Y-m-d'))
            ->set('proveedorParaAgregar', $proveedor->id)
            ->call('agregarParada')
            ->call('guardar')
            ->assertHasNoErrors();

        $ruta = RutaAcopio::where('nombre', 'Ruta Norte')->firstOrFail();

        $this->get(route('rutas.editar', $ruta->id))->assertRedirect(route('rutas.index', ['editar' => $ruta->id]));

        Livewire::test(RutasIndex::class)
            ->call('editar', $ruta->id)
            ->set('nombre', 'Ruta Norte (editada)')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('Ruta Norte (editada)', $ruta->refresh()->nombre);

        Livewire::test(RutasIndex::class)
            ->call('ver', $ruta->id)
            ->assertSet('modoRuta', 'ver')
            ->assertSee('Ruta Norte (editada)');

        Livewire::test(RutasIndex::class)
            ->call('prepararCierre', $ruta->id)
            ->set('volumenDescargadoLitros', '120')
            ->call('cerrarRuta')
            ->assertHasNoErrors();

        $this->assertSame('FINALIZADA', $ruta->refresh()->estado->value);
    }

    // ---------------------------------------------------------------- Reuniones

    public function test_reuniones_listar_crear_editar(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('reuniones.index'))->assertOk();
        $this->get(route('reuniones.crear'))->assertRedirect(route('reuniones.index', ['crear' => 1]));

        Livewire::test(ReunionesIndex::class)
            ->call('nuevo')
            ->set('tipo', TipoEvento::REUNION->value)
            ->set('tema', 'Coordinación de rutas')
            ->set('fecha', now()->format('Y-m-d'))
            ->set('horaInicio', '09:00')
            ->set('horaFin', '10:00')
            ->set('lugar', 'Centro Huata')
            ->call('guardar')
            ->assertHasNoErrors();

        $reunion = Reunion::where('tema', 'Coordinación de rutas')->firstOrFail();

        $this->get(route('reuniones.editar', $reunion->id))
            ->assertRedirect(route('reuniones.index', ['editar' => $reunion->id]));

        Livewire::test(ReunionesIndex::class)
            ->call('editar', $reunion->id)
            ->set('lugar', 'Centro Coyme')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('Centro Coyme', $reunion->refresh()->lugar);

        Livewire::test(ReunionesIndex::class)->assertSee('Coordinación de rutas');
    }

    // ---------------------------------------------------------------- Precios de temporada

    public function test_precios_temporada_listar_crear_editar(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('precios-temporada.index'))->assertOk();
        $this->get(route('precios-temporada.crear'))->assertRedirect(route('precios-temporada.index', ['crear' => 1]));

        Livewire::test(PreciosTemporadaIndex::class)
            ->call('nuevo')
            ->set('nombreTemporada', 'Precio de prueba')
            ->set('fechaInicio', now()->subDays(30)->format('Y-m-d'))
            ->set('fechaFin', now()->addDays(30)->format('Y-m-d'))
            ->set('precioPorLitro', '1.75')
            ->call('guardar')
            ->assertHasNoErrors();

        $precio = PrecioTemporada::where('nombre_temporada', 'Precio de prueba')->firstOrFail();

        $this->get(route('precios-temporada.editar', $precio->id))
            ->assertRedirect(route('precios-temporada.index', ['editar' => $precio->id]));

        Livewire::test(PreciosTemporadaIndex::class)
            ->call('editar', $precio->id)
            ->set('precioPorLitro', '1.80')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame(1.8, $precio->refresh()->precio_por_litro);
    }

    // ---------------------------------------------------------------- Liquidaciones y Pagos

    public function test_liquidaciones_listar_y_generar(): void
    {
        $this->actingAs($this->admin());
        ['proveedor' => $proveedor] = $this->sembrarEntregaAceptada();

        $this->get(route('liquidaciones.index'))->assertOk();

        Livewire::test(LiquidacionesIndex::class)
            ->call('generar')
            ->assertHasNoErrors();

        $this->assertSame(1, Liquidacion::where('proveedor_id', $proveedor->id)->count());
    }

    public function test_pagos_listar_y_registrar(): void
    {
        $encargado = $this->encargadoPagos();
        $this->actingAs($encargado);
        ['proveedor' => $proveedor] = $this->sembrarEntregaAceptada();

        Livewire::test(LiquidacionesIndex::class)->call('generar');
        $liquidacion = Liquidacion::where('proveedor_id', $proveedor->id)->firstOrFail();

        $this->get(route('pagos.index'))->assertOk();

        Livewire::test(PagosIndex::class)
            ->call('prepararPago', $liquidacion->id)
            ->set('monto', (string) $liquidacion->monto_final)
            ->set('metodoPago', 'EFECTIVO')
            ->call('registrarPago')
            ->assertHasNoErrors();

        $this->assertSame(1, PagoEntrega::where('liquidacion_id', $liquidacion->id)->count());
    }

    // ---------------------------------------------------------------- Recetas

    public function test_recetas_listar_crear_editar_ficha_y_cambiar_estado(): void
    {
        $this->actingAs($this->productorLacteos());

        $insumo = InsumoLacteo::factory()->create(['nombre_insumo' => 'Leche cruda', 'precio_por_unidad' => 1.70]);

        $this->get(route('recetas.index'))->assertOk();
        $this->get(route('recetas.crear'))->assertRedirect(route('recetas.index', ['crear' => 1]));

        Livewire::test(RecetasIndex::class)
            ->call('nuevo')
            ->set('nombreProducto', 'Queso fresco de prueba')
            ->set('categoria', CategoriaProductoDerivado::QUESO->value)
            ->set('tiempoPreparacionMinutos', '60')
            ->set('tiempoProcesoMinutos', '240')
            ->set('temperaturaConservacion', '2-6 °C')
            ->set('insumoParaAgregar', $insumo->id)
            ->set('cantidadParaAgregar', '25')
            ->call('agregarIngrediente')
            ->call('guardar')
            ->assertHasNoErrors();

        $receta = Receta::where('nombre_producto', 'Queso fresco de prueba')->firstOrFail();
        $this->assertFalse($receta->es_demostracion);

        $this->get(route('recetas.editar', $receta->id))
            ->assertRedirect(route('recetas.index', ['editar' => $receta->id]));
        $this->get(route('recetas.ficha', $receta->id))->assertOk();

        Livewire::test(RecetasIndex::class)
            ->call('editar', $receta->id)
            ->set('temperaturaConservacion', '0-4 °C')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame('0-4 °C', $receta->refresh()->temperatura_conservacion);

        Livewire::test(RecetaFicha::class, ['receta' => $receta->id])->assertOk();

        Livewire::test(RecetasIndex::class)
            ->call('cambiarEstado', $receta->id, false)
            ->assertHasNoErrors();

        $this->assertFalse((bool) $receta->refresh()->activa);
    }

    // ---------------------------------------------------------------- Producción de derivados

    public function test_produccion_derivados_listar_crear_y_anular(): void
    {
        $usuario = $this->productorLacteos();
        $this->actingAs($usuario);

        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 100.0]);

        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 5.0]],
        );

        $this->get(route('produccion-derivados.index'))->assertOk();
        $this->get(route('produccion-derivados.crear'))->assertRedirect(route('produccion-derivados.index', ['crear' => 1]));

        Livewire::test(ProduccionDerivadosIndex::class)
            ->call('nuevo')
            ->set('lineas.0.recetaId', $receta->id)
            ->set('codigoLote', 'LOTE-001')
            ->set('lineas.0.cantidadUnidades', '2')
            ->set('fechaProduccion', now()->format('Y-m-d'))
            ->call('guardar')
            ->assertHasNoErrors();

        $produccion = ProduccionDerivado::where('codigo_lote', 'LOTE-001')->firstOrFail();
        $detalle = $produccion->detalle()->firstOrFail();

        $this->assertSame(2, $detalle->cantidad_unidades_producidas);
        $this->assertSame(90.0, (float) $insumo->refresh()->cantidad_disponible);

        Livewire::test(ProduccionDerivadosIndex::class)
            ->call('anular', $produccion->id, $detalle->id)
            ->assertHasNoErrors();

        $this->assertTrue((bool) $detalle->refresh()->anulada);
        $this->assertSame(100.0, (float) $insumo->refresh()->cantidad_disponible);
    }

    // ---------------------------------------------------------------- Insumos lácteos

    public function test_insumos_listar_crear_registrar_ingreso_y_dar_de_baja(): void
    {
        $this->actingAs($this->productorLacteos());

        $this->get(route('insumos.index'))->assertOk();
        $this->get(route('insumos.crear'))->assertRedirect(route('insumos.index', ['crear' => 1]));

        Livewire::test(InsumosIndex::class)
            ->call('nuevo')
            ->set('nombreInsumo', 'Cuajo')
            ->set('unidadMedida', UnidadMedida::LITRO->value)
            ->set('precioPorUnidad', '12.5')
            ->set('stockMinimo', '5')
            ->set('cantidadInicial', '3')
            ->call('guardar')
            ->assertHasNoErrors();

        $insumo = InsumoLacteo::where('nombre_insumo', 'Cuajo')->firstOrFail();
        $this->assertSame(3.0, (float) $insumo->cantidad_disponible);
        $this->assertSame(1, MovimientoInsumo::where('insumo_id', $insumo->id)->where('tipo', 'INGRESO')->count());

        $this->get(route('insumos.editar', $insumo->id))
            ->assertRedirect(route('insumos.index', ['editar' => $insumo->id]));

        Livewire::test(InsumosIndex::class)
            ->call('editar', $insumo->id)
            ->set('precioPorUnidad', '15')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame(15.0, (float) $insumo->refresh()->precio_por_unidad);

        // "Registrar ingreso" ad-hoc se reemplazó por Compras (Fase 2) para insumos de origen
        // COMPRA (el default del formulario) — ver App\Livewire\Compras.
        $this->get(route('compras.index'))->assertOk();
        $this->get(route('compras.crear'))->assertRedirect(route('compras.index', ['crear' => 1]));

        Livewire::test(ComprasIndex::class)
            ->call('nuevo')
            ->set('numeroComprobante', 'F001-000123')
            ->set('fecha', now()->format('Y-m-d'))
            ->set('insumoParaAgregar', $insumo->id)
            ->set('cantidadParaAgregar', '8')
            ->set('costoUnitarioParaAgregar', '15')
            ->call('agregarLinea')
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame(11.0, (float) $insumo->refresh()->cantidad_disponible);

        // Tiene stock > 0: la primera confirmación exige marcar el checkbox de stock.
        Livewire::test(InsumosIndex::class)
            ->call('abrirModalBaja', $insumo->id)
            ->call('confirmarBaja')
            ->assertSet('mensajeStockBaja', fn (?string $m) => $m !== null);

        $this->assertTrue((bool) $insumo->refresh()->activo);

        Livewire::test(InsumosIndex::class)
            ->call('abrirModalBaja', $insumo->id)
            ->set('confirmarBajaConStock', true)
            ->call('confirmarBaja')
            ->assertHasNoErrors();

        $this->assertFalse((bool) $insumo->refresh()->activo);

        Livewire::test(InsumosIndex::class)
            ->call('reactivar', $insumo->id)
            ->assertHasNoErrors();

        $this->assertTrue((bool) $insumo->refresh()->activo);
    }

    // ---------------------------------------------------------------- Reportes y Auditoría

    public function test_reportes(): void
    {
        $this->actingAs($this->admin());
        $this->sembrarEntregaAceptada();

        $this->get(route('reportes.index'))->assertOk();
        Livewire::test(ReportesIndex::class)->assertOk();
    }

    public function test_auditoria(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('auditoria.index'))->assertOk();
        Livewire::test(AuditoriaIndex::class)->assertOk();
    }

    // ---------------------------------------------------------------- Helpers de datos

    /** @return array{proveedor: Proveedor} */
    private function sembrarEntregaAceptada(): array
    {
        $centro = CentroAcopio::factory()->create(['tipo_centro' => TipoCentroAcopio::CENTRO_SECTOR]);
        $proveedor = Proveedor::factory()->create(['activo' => true]);
        $tecnico = Usuario::factory()->create();

        PrecioTemporada::factory()->create([
            'fecha_inicio' => now()->subYear()->format('Y-m-d'),
            'fecha_fin' => now()->addYear()->format('Y-m-d'),
            'precio_por_litro' => 1.7,
        ]);

        $entregaId = (string) Str::uuid();

        app(EntregaRepositorio::class)->guardar(new EntregaDominio(
            id: $entregaId,
            proveedorId: $proveedor->id,
            acopiadorId: null,
            centroAcopioId: $centro->id,
            fecha: new \DateTimeImmutable('yesterday'),
            turno: Turno::MANANA,
            volumenLitros: 30.0,
            estado: new Pendiente,
            cantidadPorongos: 2,
        ));

        app(RegistrarAnalisisCalidad::class)->ejecutar(
            entregaId: $entregaId,
            tecnicoId: $tecnico->id,
            fecha: new \DateTimeImmutable('yesterday'),
            lectura: new LecturaCalidad(
                densidad: 1.031, grasa: 3.8, proteina: 3.3, lactosa: 4.6,
                temperatura: 4.0, ph: 6.7, porcentajeAguaAnadida: 0.0,
            ),
            criterioSeleccion: CriterioAnalisis::ALEATORIO,
        );

        return ['proveedor' => $proveedor];
    }
}
