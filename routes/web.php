<?php

use App\Infrastructure\Persistence\Eloquent\Reclamo;
use App\Livewire\Acopiadores\Index as AcopiadoresIndex;
use App\Livewire\Auditoria\Index as AuditoriaIndex;
use App\Livewire\Auth\Login;
use App\Livewire\Calidad\Index as CalidadIndex;
use App\Livewire\Calidad\RangosCalidad;
use App\Livewire\CentrosAcopio\Index as CentrosAcopioIndex;
use App\Livewire\Compras\Index as ComprasIndex;
use App\Livewire\Cuenta\CambiarContrasena;
use App\Livewire\Dashboard;
use App\Livewire\Entregas\Index as EntregasIndex;
use App\Livewire\InsumosLacteos\Ficha as InsumoFicha;
use App\Livewire\InsumosLacteos\Index as InsumosIndex;
use App\Livewire\Inventario\Index as InventarioIndex;
use App\Livewire\Inventario\Kardex as InventarioKardex;
use App\Livewire\Liquidaciones\Index as LiquidacionesIndex;
use App\Livewire\Pagos\Index as PagosIndex;
use App\Livewire\PreciosTemporada\Index as PreciosTemporadaIndex;
use App\Livewire\ProduccionDerivados\Index as ProduccionDerivadosIndex;
use App\Livewire\ProductosVenta\Index as ProductosVentaIndex;
use App\Livewire\Proveedores\Ficha as ProveedorFicha;
use App\Livewire\Proveedores\Index as ProveedoresIndex;
use App\Livewire\Recetas\Ficha as RecetaFicha;
use App\Livewire\Recetas\Index as RecetasIndex;
use App\Livewire\Reclamos\Index as ReclamosIndex;
use App\Livewire\Reportes\Index as ReportesIndex;
use App\Livewire\Reuniones\Index as ReunionesIndex;
use App\Livewire\Rutas\Index as RutasIndex;
use App\Livewire\Usuarios\Index as UsuariosIndex;
use App\Livewire\Ventas\Formulario as VentaFormulario;
use App\Livewire\Ventas\Index as VentasIndex;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
});

Route::post('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect()->route('login');
})->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/cuenta/contrasena', CambiarContrasena::class)->name('cuenta.contrasena');

    // Fase 3: padrón y catálogos, exclusivo del panel de administrador.
    Route::middleware('rol:ADMINISTRADOR')->group(function () {
        Route::get('/usuarios', UsuariosIndex::class)->name('usuarios.index');
        Route::get('/usuarios/crear', fn () => redirect()->route('usuarios.index', ['crear' => 1]))->name('usuarios.crear');
        Route::get('/usuarios/{usuario}/editar', fn (string $usuario) => redirect()->route('usuarios.index', ['editar' => $usuario]))->name('usuarios.editar');

        Route::get('/proveedores', ProveedoresIndex::class)->name('proveedores.index');
        Route::get('/proveedores/crear', fn () => redirect()->route('proveedores.index', ['crear' => 1]))->name('proveedores.crear');
        Route::get('/proveedores/{proveedor}/editar', fn (string $proveedor) => redirect()->route('proveedores.index', ['editar' => $proveedor]))->name('proveedores.editar');
        Route::get('/proveedores/{proveedor}', ProveedorFicha::class)->name('proveedores.ficha');

        Route::get('/acopiadores', AcopiadoresIndex::class)->name('acopiadores.index');

        // Ya no son pantallas propias (rediseño a modales, ver conversación): "crear"/"editar"
        // ahora viven como modal dentro de AcopiadoresIndex. Estas rutas se conservan solo
        // para que un enlace o marcador ya guardado siga funcionando, redirigiendo al listado
        // con el parámetro que reabre el modal.
        Route::get('/acopiadores/crear', fn () => redirect()->route('acopiadores.index', ['crear' => 1]))->name('acopiadores.crear');
        Route::get('/acopiadores/{acopiador}/editar', fn (string $acopiador) => redirect()->route('acopiadores.index', ['editar' => $acopiador]))->name('acopiadores.editar');

        Route::get('/centros-acopio', CentrosAcopioIndex::class)->name('centros-acopio.index');
        Route::get('/centros-acopio/crear', fn () => redirect()->route('centros-acopio.index', ['crear' => 1]))->name('centros-acopio.crear');
        Route::get('/centros-acopio/{centro}/editar', fn (string $centro) => redirect()->route('centros-acopio.index', ['editar' => $centro]))->name('centros-acopio.editar');

        Route::get('/reclamos', ReclamosIndex::class)->name('reclamos.index');
        // Foto de evidencia de un reclamo (disco privado: solo con sesión de ADMINISTRADOR).
        Route::get('/reclamos/{reclamo}/foto', function (string $reclamo) {
            $ruta = Reclamo::findOrFail($reclamo)->foto_ruta;
            abort_if($ruta === null || ! Storage::disk('local')->exists($ruta), 404);

            return Storage::disk('local')->response($ruta);
        })->name('reclamos.foto');

        Route::get('/rutas', RutasIndex::class)->name('rutas.index');

        // Ya no son pantallas propias (rediseño a modales, mismo patrón que Acopiadores): "crear"
        // y "editar" ahora viven como modal dentro de RutasIndex. Estas rutas se conservan solo
        // para que un enlace o marcador ya guardado siga funcionando, redirigiendo al listado
        // con el parámetro que reabre el modal.
        Route::get('/rutas/crear', fn () => redirect()->route('rutas.index', ['crear' => 1]))->name('rutas.crear');
        Route::get('/rutas/{ruta}/editar', fn (string $ruta) => redirect()->route('rutas.index', ['editar' => $ruta]))->name('rutas.editar');

        Route::get('/reuniones', ReunionesIndex::class)->name('reuniones.index');
        Route::get('/reuniones/crear', fn () => redirect()->route('reuniones.index', ['crear' => 1]))->name('reuniones.crear');
        Route::get('/reuniones/{reunion}/editar', fn (string $reunion) => redirect()->route('reuniones.index', ['editar' => $reunion]))->name('reuniones.editar');

        Route::get('/precios-temporada', PreciosTemporadaIndex::class)->name('precios-temporada.index');
        Route::get('/precios-temporada/crear', fn () => redirect()->route('precios-temporada.index', ['crear' => 1]))->name('precios-temporada.crear');
        Route::get('/precios-temporada/{precio}/editar', fn (string $precio) => redirect()->route('precios-temporada.index', ['editar' => $precio]))->name('precios-temporada.editar');

        Route::get('/calidad/rangos', RangosCalidad::class)->name('rangos-calidad.index');

        Route::get('/productos-venta', ProductosVentaIndex::class)->name('productos-venta.index');

        Route::get('/auditoria', AuditoriaIndex::class)->name('auditoria.index');
        Route::get('/reportes', ReportesIndex::class)->name('reportes.index');
    });

    // Fase 4: operación y dinero. Entregas/Calidad son de solo consulta (el registro y la
    // cancelación se hacen desde la app móvil) y quedan abiertas a cualquier usuario
    // autenticado, igual que el panel de control.
    Route::get('/entregas', EntregasIndex::class)->name('entregas.index');
    Route::get('/calidad', CalidadIndex::class)->name('calidad.index');

    // Liquidaciones y Pagos: administrador y encargado de pagos.
    Route::middleware('rol:ADMINISTRADOR,ENCARGADO_PAGOS')->group(function () {
        Route::get('/liquidaciones', LiquidacionesIndex::class)->name('liquidaciones.index');
        Route::get('/pagos', PagosIndex::class)->name('pagos.index');
    });

    // Fase 5: panel del productor de lácteos, con control de stock, recetas (ficha técnica de
    // costos) y trazabilidad lote a lote — ver App\Domain\Receta / InsumoLacteo / TipoMovimiento.
    Route::middleware('rol:ADMINISTRADOR,PRODUCTOR_LACTEOS')->group(function () {
        // Sin "editar" para una producción ya registrada: es un hecho histórico con costo
        // congelado (ver ProduccionDerivado). Lo único que se le puede hacer es anular.
        Route::get('/produccion-derivados', ProduccionDerivadosIndex::class)->name('produccion-derivados.index');
        Route::get('/produccion-derivados/crear', fn () => redirect()->route('produccion-derivados.index', ['crear' => 1]))->name('produccion-derivados.crear');

        Route::get('/recetas', RecetasIndex::class)->name('recetas.index');
        Route::get('/recetas/crear', fn () => redirect()->route('recetas.index', ['crear' => 1]))->name('recetas.crear');
        Route::get('/recetas/{receta}/editar', fn (string $receta) => redirect()->route('recetas.index', ['editar' => $receta]))->name('recetas.editar');
        Route::get('/recetas/{receta}', RecetaFicha::class)->name('recetas.ficha');

        Route::get('/insumos', InsumosIndex::class)->name('insumos.index');
        Route::get('/insumos/crear', fn () => redirect()->route('insumos.index', ['crear' => 1]))->name('insumos.crear');
        Route::get('/insumos/{insumo}/editar', fn (string $insumo) => redirect()->route('insumos.index', ['editar' => $insumo]))->name('insumos.editar');
        Route::get('/insumos/{insumo}', InsumoFicha::class)->name('insumos.ficha');

        // Sin "editar" para una venta ya registrada: es un hecho histórico con precios
        // congelados (ver App\Domain\Venta). Lo único que se le puede hacer es anular.
        Route::get('/ventas', VentasIndex::class)->name('ventas.index');
        Route::get('/ventas/crear', VentaFormulario::class)->name('ventas.crear');

        // EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): sin "editar"
        // para una compra ya registrada — hecho histórico con costos congelados (ver
        // App\Domain\Compra). Lo único que se le puede hacer es anular.
        Route::get('/compras', ComprasIndex::class)->name('compras.index');
        Route::get('/compras/crear', fn () => redirect()->route('compras.index', ['crear' => 1]))->name('compras.crear');

        Route::get('/inventario', InventarioIndex::class)->name('inventario.index');
        Route::get('/inventario/kardex', InventarioKardex::class)->name('inventario.kardex');
    });
});
