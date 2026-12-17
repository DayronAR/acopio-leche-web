<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\InsumosLacteos\CrearInsumoLacteo;
use App\Application\InsumosLacteos\DarDeBajaInsumo;
use App\Application\ProduccionDerivados\AnularProduccionDerivado;
use App\Application\ProduccionDerivados\RegistrarProduccionDerivado;
use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\CalcularCostosReceta;
use App\Application\Recetas\GuardarReceta;
use App\Application\Ventas\AnularVenta;
use App\Application\Ventas\RegistrarVenta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\TipoComprobante;
use App\Domain\Enums\TipoDocumentoCliente;
use App\Domain\Enums\UnidadMedida;
use App\Domain\Exceptions\InsumoEnRecetasActivasException;
use App\Domain\Exceptions\StockProductoInsuficienteParaAnularException;
use App\Domain\Exceptions\VentaStockInsuficienteException;
use App\Domain\Exceptions\VentaYaAnuladaException;
use App\Domain\ValueObjects\ResumenComprobante;
use App\Domain\VentaLinea as VentaLineaDominio;
use App\Infrastructure\Persistence\Eloquent\DetalleProduccionDerivado;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\LineaVenta;
use App\Infrastructure\Persistence\Eloquent\MovimientoInsumo;
use App\Infrastructure\Persistence\Eloquent\MovimientoProductoVenta;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Infrastructure\Persistence\Eloquent\Venta as VentaEloquent;
use Database\Seeders\SeriesComprobanteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SOLO DE PRUEBA (no toca código de producción). Recorre el flujo completo real, con los casos
 * de uso reales (sin Fakes): insumos → recetas → productos de venta → producción → ventas →
 * comprobantes → anulaciones, verificando números exactos en cada paso, tal como lo pidió el
 * interesado.
 *
 * "Leche fresca" ya no es un producto de origen=INSUMO especial: es una receta más (1 litro de
 * leche cruda por unidad), igual que Queso — también necesita su propia producción antes de
 * tener stock para vender (ver CAMBIO 2, simplificación de Productos de venta).
 *
 * Todo corre contra la base de pruebas (SQLite en memoria vía RefreshDatabase, ver
 * phpunit.xml), nunca contra `acopio_leche`.
 */
class FlujoVentaQuesoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SeriesComprobanteSeeder::class);

        $this->admin = Usuario::factory()->create(); // rol ADMINISTRADOR por defecto (ver UsuarioFactory)
        $this->actingAs($this->admin);
    }

    public function test_flujo_completo_de_venta_de_queso(): void
    {
        // ---------------------------------------------------------------
        // 1. INSUMOS con ingreso inicial
        // ---------------------------------------------------------------
        $lecheCruda = app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Leche cruda',
            unidadMedida: UnidadMedida::LITRO,
            precioPorUnidad: 1.70,
            stockMinimo: 10,
            cantidadInicial: 100,
        );
        $cuajo = app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Cuajo en polvo',
            unidadMedida: UnidadMedida::GRAMO,
            precioPorUnidad: 0.80,
            stockMinimo: 5,
            cantidadInicial: 50,
        );
        $sal = app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Sal',
            unidadMedida: UnidadMedida::GRAMO,
            precioPorUnidad: 0.01,
            stockMinimo: 50,
            cantidadInicial: 500,
        );
        $cloruro = app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Cloruro de calcio',
            unidadMedida: UnidadMedida::GRAMO,
            precioPorUnidad: 0.05,
            stockMinimo: 10,
            cantidadInicial: 100,
        );

        foreach ([$lecheCruda->id, $cuajo->id, $sal->id, $cloruro->id] as $insumoId) {
            $this->assertSame(
                1,
                MovimientoInsumo::where('insumo_id', $insumoId)->where('tipo', 'INGRESO')->count(),
                "Se esperaba un movimiento de ingreso inicial para el insumo {$insumoId}.",
            );
        }
        $this->assertSame(100.0, (float) InsumoLacteo::find($lecheCruda->id)->cantidad_disponible);
        $this->assertSame(50.0, (float) InsumoLacteo::find($cuajo->id)->cantidad_disponible);
        $this->assertSame(500.0, (float) InsumoLacteo::find($sal->id)->cantidad_disponible);
        $this->assertSame(100.0, (float) InsumoLacteo::find($cloruro->id)->cantidad_disponible);

        // ---------------------------------------------------------------
        // 2. RECETAS: "Queso fresco" para 1 unidad, "Leche fresca" 1:1 con leche cruda
        // ---------------------------------------------------------------
        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [
                ['insumoId' => $lecheCruda->id, 'cantidad' => 2.5],
                ['insumoId' => $cuajo->id, 'cantidad' => 0.5],
                ['insumoId' => $sal->id, 'cantidad' => 5],
                ['insumoId' => $cloruro->id, 'cantidad' => 1],
            ],
        );

        $costos = app(CalcularCostosReceta::class)->ejecutar($receta->id);
        $this->assertSame(4.75, $costos->costoPorUnidad);

        $recetaLecheFresca = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Leche fresca',
            categoria: CategoriaProductoDerivado::OTRO,
            tiempoPreparacionMinutos: 0,
            tiempoProcesoMinutos: 0,
            temperaturaConservacion: 'Refrigerada',
            ingredientes: [['insumoId' => $lecheCruda->id, 'cantidad' => 1.0]],
        );

        // ---------------------------------------------------------------
        // 3. PRODUCTOS DE VENTA (se crean al fijar el precio, ver GuardarProductoVenta)
        // ---------------------------------------------------------------
        $queso = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $receta->id,
            precioUnitario: 12.00,
            precioMayorista: 10.00,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );
        $lecheFresca = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $recetaLecheFresca->id,
            precioUnitario: 2.50,
            precioMayorista: 2.20,
            cantidadMinimaMayorista: 10,
            tipoAfectacionIgv: TipoAfectacionIgv::EXONERADO,
        );
        $quesoId = $queso->id;
        $lecheFrescaId = $lecheFresca->id;

        $this->assertSame('CONFIGURADO', ProductoVenta::find($quesoId)->estado->value);
        $this->assertSame('CONFIGURADO', ProductoVenta::find($lecheFrescaId)->estado->value);

        // ---------------------------------------------------------------
        // 4. PRODUCCIÓN de 10 quesos y 50 L de leche fresca
        // ---------------------------------------------------------------
        $produccion = app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $receta->id, 'cantidadUnidades' => 10]],
            codigoLote: 'LOTE-001',
            fechaProduccion: now()->toImmutable(),
            responsableId: $this->admin->id,
            observaciones: null,
        );
        $detalleId = $produccion->detalle[0]->id;

        $this->assertSame(75.0, (float) InsumoLacteo::find($lecheCruda->id)->cantidad_disponible);
        $this->assertSame(45.0, (float) InsumoLacteo::find($cuajo->id)->cantidad_disponible);
        $this->assertSame(450.0, (float) InsumoLacteo::find($sal->id)->cantidad_disponible);
        $this->assertSame(90.0, (float) InsumoLacteo::find($cloruro->id)->cantidad_disponible);
        $this->assertSame(10, ProductoVenta::find($quesoId)->stock_propio);
        $this->assertSame(47.50, DetalleProduccionDerivado::find($detalleId)->costo_total);

        app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $recetaLecheFresca->id, 'cantidadUnidades' => 50]],
            codigoLote: 'LOTE-LECHE-001',
            fechaProduccion: now()->toImmutable(),
            responsableId: $this->admin->id,
            observaciones: null,
        );

        $this->assertSame(25.0, (float) InsumoLacteo::find($lecheCruda->id)->cantidad_disponible);
        $this->assertSame(50, ProductoVenta::find($lecheFrescaId)->stock_propio);

        // ---------------------------------------------------------------
        // 5. VENTA 1 — BOLETA, cliente varios: 3 quesos + 4 L leche (precio unitario)
        // ---------------------------------------------------------------
        $venta1 = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [
                ['productoVentaId' => $quesoId, 'cantidad' => 3],
                ['productoVentaId' => $lecheFrescaId, 'cantidad' => 4],
            ],
            fecha: now()->toImmutable(),
            usuarioId: $this->admin->id,
        );

        $lineaQueso1 = LineaVenta::where('venta_id', $venta1->id)->where('producto_venta_id', $quesoId)->firstOrFail();
        $lineaLeche1 = LineaVenta::where('venta_id', $venta1->id)->where('producto_venta_id', $lecheFrescaId)->firstOrFail();
        $this->assertSame(36.00, $lineaQueso1->subtotal);
        $this->assertSame('UNITARIO', $lineaQueso1->tipo_precio->value);
        $this->assertSame(10.00, $lineaLeche1->subtotal);
        $this->assertSame('UNITARIO', $lineaLeche1->tipo_precio->value);

        $resumen1 = $this->resumenDe($venta1->id);
        $this->assertSame(30.51, $resumen1->operacionGravada);
        $this->assertSame(5.49, $resumen1->igv);
        $this->assertSame(10.00, $resumen1->operacionExonerada);
        $this->assertSame(46.00, $resumen1->total);
        $this->assertSame(46.00, $venta1->total);

        $this->assertSame(TipoComprobante::BOLETA, $venta1->tipoComprobante);
        $this->assertSame('B001', $venta1->serie);
        $this->assertSame(1, $venta1->correlativo);

        $this->assertSame(7, ProductoVenta::find($quesoId)->stock_propio);
        $this->assertSame(46, ProductoVenta::find($lecheFrescaId)->stock_propio);
        $this->assertSame(25.0, (float) InsumoLacteo::find($lecheCruda->id)->cantidad_disponible);

        // ---------------------------------------------------------------
        // 6. VENTA 2 — FACTURA, con RUC: 5 quesos + 10 L leche (llegan a mayorista)
        // ---------------------------------------------------------------
        $venta2 = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: TipoDocumentoCliente::RUC,
            numeroDocumentoCliente: '20123456789',
            nombreCliente: 'Distribuidora SAC',
            direccionCliente: null,
            lineas: [
                ['productoVentaId' => $quesoId, 'cantidad' => 5],
                ['productoVentaId' => $lecheFrescaId, 'cantidad' => 10],
            ],
            fecha: now()->toImmutable(),
            usuarioId: $this->admin->id,
        );

        $lineaQueso2 = LineaVenta::where('venta_id', $venta2->id)->where('producto_venta_id', $quesoId)->firstOrFail();
        $lineaLeche2 = LineaVenta::where('venta_id', $venta2->id)->where('producto_venta_id', $lecheFrescaId)->firstOrFail();
        $this->assertSame(50.00, $lineaQueso2->subtotal);
        $this->assertSame('MAYORISTA', $lineaQueso2->tipo_precio->value);
        $this->assertSame(22.00, $lineaLeche2->subtotal);
        $this->assertSame('MAYORISTA', $lineaLeche2->tipo_precio->value);

        $resumen2 = $this->resumenDe($venta2->id);
        $this->assertSame(42.37, $resumen2->operacionGravada);
        $this->assertSame(7.63, $resumen2->igv);
        $this->assertSame(22.00, $resumen2->operacionExonerada);
        $this->assertSame(72.00, $resumen2->total);
        $this->assertSame(72.00, $venta2->total);

        $this->assertSame(TipoComprobante::FACTURA, $venta2->tipoComprobante);
        $this->assertSame('F001', $venta2->serie);
        $this->assertSame(1, $venta2->correlativo);

        $this->assertSame(2, ProductoVenta::find($quesoId)->stock_propio);
        $this->assertSame(36, ProductoVenta::find($lecheFrescaId)->stock_propio);
        $this->assertSame(25.0, (float) InsumoLacteo::find($lecheCruda->id)->cantidad_disponible);

        // ---------------------------------------------------------------
        // 7. BLOQUEOS — el stock no debe cambiar en ninguno
        // ---------------------------------------------------------------

        // 7a. Vender 3 quesos con stock 2.
        try {
            app(RegistrarVenta::class)->ejecutar(
                tipoDocumentoCliente: null,
                numeroDocumentoCliente: null,
                nombreCliente: null,
                direccionCliente: null,
                lineas: [['productoVentaId' => $quesoId, 'cantidad' => 3]],
                fecha: now()->toImmutable(),
                usuarioId: $this->admin->id,
            );
            $this->fail('Se esperaba VentaStockInsuficienteException (7a).');
        } catch (VentaStockInsuficienteException $e) {
            $this->assertSame(3, $e->faltantes[0]->cantidadNecesaria);
            $this->assertSame(2, $e->faltantes[0]->cantidadDisponible);
        }
        $this->assertSame(2, ProductoVenta::find($quesoId)->stock_propio);

        // 7b. Una venta con dos líneas del mismo producto (1 + 2 quesos) > stock 2.
        try {
            app(RegistrarVenta::class)->ejecutar(
                tipoDocumentoCliente: null,
                numeroDocumentoCliente: null,
                nombreCliente: null,
                direccionCliente: null,
                lineas: [
                    ['productoVentaId' => $quesoId, 'cantidad' => 1],
                    ['productoVentaId' => $quesoId, 'cantidad' => 2],
                ],
                fecha: now()->toImmutable(),
                usuarioId: $this->admin->id,
            );
            $this->fail('Se esperaba VentaStockInsuficienteException (7b).');
        } catch (VentaStockInsuficienteException $e) {
            $this->assertSame(3, $e->faltantes[0]->cantidadNecesaria);
            $this->assertSame(2, $e->faltantes[0]->cantidadDisponible);
        }
        $this->assertSame(2, ProductoVenta::find($quesoId)->stock_propio);
        $this->assertSame(2, VentaEloquent::count());

        // 7c. Anular la producción: el stock de queso (2) ya no alcanza para reponer las 10
        // unidades que esta producción aportó.
        try {
            app(AnularProduccionDerivado::class)->ejecutar($produccion->id, $detalleId, now()->toImmutable());
            $this->fail('Se esperaba StockProductoInsuficienteParaAnularException (7c).');
        } catch (StockProductoInsuficienteParaAnularException $e) {
            $this->assertSame(10, $e->cantidadAportada);
            $this->assertSame(2, $e->stockDisponible);
            $this->assertStringContainsString('8', $e->getMessage());
        }
        $this->assertFalse((bool) DetalleProduccionDerivado::find($detalleId)->anulada);

        // 7d. Dar de baja Leche cruda: es ingrediente de DOS recetas activas (Queso fresco y
        // Leche fresca) — bloquea por InsumoEnRecetasActivasException, nombrando ambas.
        try {
            app(DarDeBajaInsumo::class)->ejecutar($lecheCruda->id, $this->admin->id);
            $this->fail('Se esperaba InsumoEnRecetasActivasException (7d).');
        } catch (InsumoEnRecetasActivasException $e) {
            $this->assertSame(['Leche fresca', 'Queso fresco'], $e->nombresRecetas);
        }
        $this->assertTrue((bool) InsumoLacteo::find($lecheCruda->id)->activo);

        // ---------------------------------------------------------------
        // 8. ANULAR VENTA 1 con motivo
        // ---------------------------------------------------------------
        try {
            app(AnularVenta::class)->ejecutar($venta1->id, '', $this->admin->id, now()->toImmutable());
            $this->fail('Se esperaba InvalidArgumentException por motivo vacío (8, sin motivo).');
        } catch (\InvalidArgumentException) {
            // esperado
        }
        $this->assertFalse((bool) VentaEloquent::find($venta1->id)->anulada);

        $motivoAnulacion = 'El cliente devolvió el producto por un defecto de calidad.';
        app(AnularVenta::class)->ejecutar($venta1->id, $motivoAnulacion, $this->admin->id, now()->toImmutable());

        $this->assertTrue((bool) VentaEloquent::find($venta1->id)->anulada);
        $this->assertSame($motivoAnulacion, VentaEloquent::find($venta1->id)->motivo_anulacion);
        $this->assertSame(5, ProductoVenta::find($quesoId)->stock_propio);
        $this->assertSame(40, ProductoVenta::find($lecheFrescaId)->stock_propio);

        $this->assertSame(
            1,
            MovimientoProductoVenta::where('venta_id', $venta1->id)->where('producto_venta_id', $quesoId)->where('tipo', 'REVERSION_VENTA')->count(),
        );
        $this->assertSame(
            1,
            MovimientoProductoVenta::where('venta_id', $venta1->id)->where('producto_venta_id', $lecheFrescaId)->where('tipo', 'REVERSION_VENTA')->count(),
        );

        try {
            app(AnularVenta::class)->ejecutar($venta1->id, 'Segundo intento', $this->admin->id, now()->toImmutable());
            $this->fail('Se esperaba VentaYaAnuladaException (8, doble anulación).');
        } catch (VentaYaAnuladaException) {
            // esperado
        }
        $this->assertSame(5, ProductoVenta::find($quesoId)->stock_propio);
        $this->assertSame(40, ProductoVenta::find($lecheFrescaId)->stock_propio);

        // ---------------------------------------------------------------
        // 9. CORRELATIVO: nueva boleta de 1 queso → B001-2 (el 1 anulado no se reutiliza)
        // ---------------------------------------------------------------
        $venta3 = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $quesoId, 'cantidad' => 1]],
            fecha: now()->toImmutable(),
            usuarioId: $this->admin->id,
        );

        $this->assertSame(TipoComprobante::BOLETA, $venta3->tipoComprobante);
        $this->assertSame('B001', $venta3->serie);
        $this->assertSame(2, $venta3->correlativo);
        $this->assertSame(4, ProductoVenta::find($quesoId)->stock_propio);

        // ---------------------------------------------------------------
        // 10. PRECIOS CONGELADOS: cambiar precio de QUESO y la tasa de IGV no debe alterar la
        // Venta 2, ya emitida.
        // ---------------------------------------------------------------
        app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $receta->id,
            precioUnitario: 15.00,
            precioMayorista: 10.00,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );
        config(['comprobantes.tasa_igv' => 25.0]);

        $lineaQueso2Actualizada = LineaVenta::where('venta_id', $venta2->id)->where('producto_venta_id', $quesoId)->firstOrFail();
        $this->assertSame(10.00, (float) $lineaQueso2Actualizada->precio_aplicado);
        $this->assertSame(50.00, (float) $lineaQueso2Actualizada->subtotal);
        $this->assertSame(18.00, (float) $lineaQueso2Actualizada->tasa_igv);

        $resumen2TrasElCambio = $this->resumenDe($venta2->id);
        $this->assertSame(42.37, $resumen2TrasElCambio->operacionGravada);
        $this->assertSame(7.63, $resumen2TrasElCambio->igv);
        $this->assertSame(22.00, $resumen2TrasElCambio->operacionExonerada);
        $this->assertSame(72.00, $resumen2TrasElCambio->total);

        // ---------------------------------------------------------------
        // 11. PDF de comprobantes — se verifica el HTML generado por la vista (mismo dato que
        // recibe dompdf), sin pasar por la conversión a PDF binario.
        // ---------------------------------------------------------------
        $htmlVenta2 = $this->renderComprobante($venta2->id, null, null, null);
        $this->assertStringContainsString('DOCUMENTO INTERNO — NO VÁLIDO COMO COMPROBANTE TRIBUTARIO', $htmlVenta2);
        $this->assertStringContainsString('DATOS DEL EMISOR PENDIENTES DE CONFIGURAR', $htmlVenta2);

        $htmlVenta1Anulada = $this->renderComprobante($venta1->id, null, null, null);
        $this->assertStringContainsString('DOCUMENTO INTERNO — NO VÁLIDO COMO COMPROBANTE TRIBUTARIO', $htmlVenta1Anulada);
        $this->assertStringContainsString('ANULADA', $htmlVenta1Anulada);
        $this->assertStringContainsString($motivoAnulacion, $htmlVenta1Anulada);
    }

    private function resumenDe(string $ventaId): ResumenComprobante
    {
        $lineas = LineaVenta::where('venta_id', $ventaId)->get()->map(fn (LineaVenta $l) => new VentaLineaDominio(
            id: $l->id,
            productoVentaId: $l->producto_venta_id,
            cantidad: $l->cantidad,
            precioAplicado: $l->precio_aplicado,
            tipoPrecio: $l->tipo_precio,
            subtotal: $l->subtotal,
            tipoAfectacionIgv: $l->tipo_afectacion_igv,
            tasaIgv: $l->tasa_igv,
        ))->all();

        return ResumenComprobante::desde($lineas);
    }

    private function renderComprobante(string $ventaId, ?string $razonSocial, ?string $ruc, ?string $direccion): string
    {
        $venta = VentaEloquent::with(['lineas.productoVenta', 'usuario', 'usuarioAnulacion'])->findOrFail($ventaId);

        return view('ventas.pdf.comprobante', [
            'venta' => $venta,
            'resumen' => $this->resumenDe($ventaId),
            'emisorRazonSocial' => $razonSocial,
            'emisorRuc' => $ruc,
            'emisorDireccion' => $direccion,
        ])->render();
    }
}
