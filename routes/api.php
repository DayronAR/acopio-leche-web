<?php

use App\Http\Controllers\Api\ProveedorController;
use App\Http\Controllers\Api\V1\AdminEnLineaController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ConsultaDocumentoController;
use App\Http\Controllers\Api\V1\InventarioController;
use App\Http\Controllers\Api\V1\ReclamosController;
use App\Http\Controllers\Api\V1\SyncAnalisisController;
use App\Http\Controllers\Api\V1\SyncController;
use App\Http\Controllers\Api\V1\SyncPagosController;
use App\Http\Controllers\Api\V1\SyncSubidaController;
use App\Http\Controllers\Api\V1\VentasController;
use Illuminate\Support\Facades\Route;

// Endpoint REST de sincronización de padrón, previo a /api/v1 (ver docs/api-contrato.md: "piloto
// de sincronización unidireccional Proveedor/Entrega", sin reemplazo todavía para crear/editar/
// eliminar un proveedor desde la app — esa "subida" es una fase posterior). Exclusivo de
// ADMINISTRADOR (RolUsuario): sin esto, cualquier token de Sanctum autenticado —incluido un
// ACOPIADOR— podía listar TODO el padrón (incluidos eliminados) y crear/editar/eliminar
// proveedores, sin ningún aislamiento por rol. Mismo middleware que ya protege /proveedores en
// el panel web (routes/web.php).
Route::prefix('proveedores')->middleware(['auth:sanctum', 'rol:ADMINISTRADOR'])->group(function () {
    Route::get('/', [ProveedorController::class, 'index']);
    Route::post('/', [ProveedorController::class, 'store']);
    Route::put('/{id}', [ProveedorController::class, 'update']);
    Route::delete('/{id}', [ProveedorController::class, 'destroy']);
});

// API de sincronización móvil versionada (docs/api-contrato.md). Coexiste con /api/proveedores
// de arriba, no lo reemplaza en esta fase.
Route::prefix('v1/auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::put('/contrasena', [AuthController::class, 'cambiarContrasena'])->middleware(['auth:sanctum', 'throttle:auth-login']);
});

Route::prefix('v1/sync')->middleware('auth:sanctum')->group(function () {
    Route::get('/bajada', [SyncController::class, 'bajada']);
    // Fase 5 — bajada del rol PRODUCTOR: solo sus propias entregas (RN-29).
    Route::get('/bajada/productor', [SyncController::class, 'bajadaProductor']);
    // Fase 7 — bajada del rol ADMINISTRADOR: centros, acopiadores, rutas, entregas y análisis de todos.
    Route::get('/bajada/administrador', [SyncController::class, 'bajadaAdministrador']);
    // Fase 10 — encargado de pagos: baja liquidaciones con sus pagos y sube los pagos que registra.
    Route::get('/bajada/pagos', [SyncController::class, 'bajadaPagos']);
    Route::put('/pagos/{id}', [SyncPagosController::class, 'pago']);
    // Fase 4 — subida. PUT + id en la URL: upsert idempotente, reenviar no duplica.
    Route::put('/entregas/{id}', [SyncSubidaController::class, 'entrega']);
    Route::put('/rutas/{id}/avance', [SyncSubidaController::class, 'avanceRuta']);
    // Fase 6 — análisis de calidad registrado en la app (rol ADMINISTRADOR).
    Route::put('/analisis/{id}', [SyncAnalisisController::class, 'analisis']);
    // Fase 9 — reclamo del productor (multipart por la foto opcional, por eso POST).
    Route::post('/reclamos/{id}', [ReclamosController::class, 'subir']);
});

// Fase 8 — ventas desde la app, solo ADMINISTRADOR y solo con conexión (el stock y el correlativo
// se deciden en el servidor al momento). Mismos casos de uso que la pantalla web de Ventas.
Route::prefix('v1/ventas')->middleware(['auth:sanctum', 'rol:ADMINISTRADOR'])->group(function () {
    Route::get('/productos', [VentasController::class, 'productos']);
    Route::get('/', [VentasController::class, 'index']);
    Route::put('/{id}', [VentasController::class, 'registrar']);
    Route::post('/{id}/anular', [VentasController::class, 'anular']);
});

// Fase 12 — la sección Inventario de la web en la app del ADMINISTRADOR (solo lectura).
Route::get('v1/inventario', InventarioController::class)->middleware(['auth:sanctum', 'rol:ADMINISTRADOR']);

// Autocompletar el cliente de una venta con su DNI/RUC (el token del servicio solo en el servidor).
Route::get('v1/clientes/consulta', ConsultaDocumentoController::class)
    ->middleware(['auth:sanctum', 'rol:ADMINISTRADOR', 'throttle:60,1']);

// Fase 9 — reclamos: el ADMINISTRADOR los resuelve en línea; la foto la ve él o el productor dueño.
Route::prefix('v1/reclamos')->middleware('auth:sanctum')->group(function () {
    Route::post('/{id}/resolver', [ReclamosController::class, 'resolver'])->middleware('rol:ADMINISTRADOR');
    Route::get('/{id}/foto', [ReclamosController::class, 'foto']);
});

// Fase 11 — el ADMINISTRADOR desde la app, en línea: guardar/borrar rutas y generar liquidaciones,
// con los mismos casos de uso que la web.
Route::prefix('v1/admin')->middleware(['auth:sanctum', 'rol:ADMINISTRADOR'])->group(function () {
    Route::put('/rutas/{id}', [AdminEnLineaController::class, 'guardarRuta']);
    Route::delete('/rutas/{id}', [AdminEnLineaController::class, 'eliminarRuta']);
    Route::post('/liquidaciones/generar', [AdminEnLineaController::class, 'generarLiquidaciones']);
    Route::put('/acopiadores/{id}', [AdminEnLineaController::class, 'guardarAcopiador']);
    Route::delete('/acopiadores/{id}', [AdminEnLineaController::class, 'eliminarAcopiador']);
});
