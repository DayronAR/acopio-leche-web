<?php

declare(strict_types=1);

namespace Tests\Feature\Ventas;

use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\GuardarReceta;
use App\Application\Ventas\AnularVenta;
use App\Application\Ventas\RegistrarVenta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\TipoComprobante;
use App\Domain\Enums\TipoDocumentoCliente;
use App\Domain\Exceptions\VentaStockInsuficienteException;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Domain\Repositories\SerieComprobanteRepositorio;
use App\Domain\ValueObjects\ResumenComprobante;
use App\Domain\VentaLinea as VentaLineaDominio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\LineaVenta;
use App\Infrastructure\Persistence\Eloquent\SerieComprobante;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Infrastructure\Persistence\Eloquent\Venta as VentaEloquent;
use Database\Seeders\SeriesComprobanteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): numeración de
 * comprobantes (serie/correlativo, sin saltos ni reutilización), derivación BOLETA/FACTURA,
 * congelamiento de la tasa de IGV, y el contenido del PDF (aviso de emisor pendiente, sello de
 * anulada) — probado renderizando la vista directamente (lo que realmente decide el contenido
 * del PDF), sin pasar por dompdf.
 */
class ComprobanteVentaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SeriesComprobanteSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** "Leche fresca" ya no es un origen=INSUMO especial: es una receta más (1 insumo, cantidad 1:1). */
    private function configurarLecheFresca(float $stockInicial = 1000.0): string
    {
        $insumo = InsumoLacteo::factory()->create();

        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Leche fresca',
            categoria: CategoriaProductoDerivado::OTRO,
            tiempoPreparacionMinutos: 0,
            tiempoProcesoMinutos: 0,
            temperaturaConservacion: 'Refrigerada',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 1.0]],
        );

        $producto = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $receta->id,
            precioUnitario: 3.0,
            precioMayorista: 2.5,
            cantidadMinimaMayorista: 10,
            tipoAfectacionIgv: TipoAfectacionIgv::EXONERADO,
        );

        app(ProductoVentaRepositorio::class)->guardar(
            app(ProductoVentaRepositorio::class)->buscarPorId($producto->id)->conStockPropio((int) $stockInicial),
        );

        return $producto->id;
    }

    private function renderComprobante(VentaEloquent $venta, ?string $razonSocial, ?string $ruc, ?string $direccion): string
    {
        $venta->loadMissing(['lineas.productoVenta', 'usuario', 'usuarioAnulacion']);

        $lineasDominio = $venta->lineas->map(fn (LineaVenta $l) => new VentaLineaDominio(
            id: $l->id,
            productoVentaId: $l->producto_venta_id,
            cantidad: $l->cantidad,
            precioAplicado: $l->precio_aplicado,
            tipoPrecio: $l->tipo_precio,
            subtotal: $l->subtotal,
            tipoAfectacionIgv: $l->tipo_afectacion_igv,
            tasaIgv: $l->tasa_igv,
        ))->all();

        return view('ventas.pdf.comprobante', [
            'venta' => $venta,
            'resumen' => ResumenComprobante::desde($lineasDominio),
            'emisorRazonSocial' => $razonSocial,
            'emisorRuc' => $ruc,
            'emisorDireccion' => $direccion,
        ])->render();
    }

    public function test_dos_ventas_en_secuencia_reciben_correlativos_1_y_2(): void
    {
        $productoId = $this->configurarLecheFresca();
        $usuario = Usuario::factory()->create();

        $venta1 = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 2]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $venta2 = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 3]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $this->assertSame(1, $venta1->correlativo);
        $this->assertSame(2, $venta2->correlativo);
        $this->assertSame('B001', $venta1->serie);
        $this->assertSame('B001', $venta2->serie);
    }

    public function test_venta_bloqueada_por_stock_no_consume_correlativo(): void
    {
        $productoId = $this->configurarLecheFresca(stockInicial: 5.0);
        $usuario = Usuario::factory()->create();

        try {
            app(RegistrarVenta::class)->ejecutar(
                tipoDocumentoCliente: null,
                numeroDocumentoCliente: null,
                nombreCliente: null,
                direccionCliente: null,
                lineas: [['productoVentaId' => $productoId, 'cantidad' => 10]],
                fecha: now()->toImmutable(),
                usuarioId: $usuario->id,
            );
            $this->fail('Se esperaba VentaStockInsuficienteException.');
        } catch (VentaStockInsuficienteException) {
            // esperado
        }

        $this->assertSame(0, SerieComprobante::where('tipo_comprobante', 'BOLETA')->firstOrFail()->correlativo_actual);
    }

    public function test_reservar_correlativo_dentro_de_una_transaccion_que_falla_no_consume_numero(): void
    {
        try {
            DB::transaction(function () {
                app(SerieComprobanteRepositorio::class)->reservarSiguienteCorrelativo(TipoComprobante::BOLETA);

                throw new \RuntimeException('Fallo forzado después de reservar.');
            });
            $this->fail('Se esperaba RuntimeException.');
        } catch (\RuntimeException) {
            // esperado
        }

        $this->assertSame(0, SerieComprobante::where('tipo_comprobante', 'BOLETA')->firstOrFail()->correlativo_actual);
    }

    public function test_anular_no_libera_ni_reutiliza_el_correlativo(): void
    {
        $productoId = $this->configurarLecheFresca();
        $usuario = Usuario::factory()->create();

        $venta1 = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 2]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        app(AnularVenta::class)->ejecutar($venta1->id, 'Motivo', $usuario->id, now()->toImmutable());

        $this->assertSame(1, SerieComprobante::where('tipo_comprobante', 'BOLETA')->firstOrFail()->correlativo_actual);

        $venta2 = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 2]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $this->assertSame(2, $venta2->correlativo);
    }

    public function test_sin_documento_o_con_dni_emite_boleta_y_con_ruc_emite_factura(): void
    {
        $productoId = $this->configurarLecheFresca();
        $usuario = Usuario::factory()->create();

        $ventaVarios = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 2]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $ventaDni = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: TipoDocumentoCliente::DNI,
            numeroDocumentoCliente: '12345678',
            nombreCliente: 'Juan Pérez',
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 2]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $ventaRuc = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: TipoDocumentoCliente::RUC,
            numeroDocumentoCliente: '12345678901',
            nombreCliente: 'Distribuidora SAC',
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 2]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $this->assertSame(TipoComprobante::BOLETA, $ventaVarios->tipoComprobante);
        $this->assertSame(TipoComprobante::BOLETA, $ventaDni->tipoComprobante);
        $this->assertSame(TipoComprobante::FACTURA, $ventaRuc->tipoComprobante);
        $this->assertSame('F001', $ventaRuc->serie);
    }

    public function test_cambiar_la_tasa_de_igv_despues_no_altera_un_comprobante_ya_emitido(): void
    {
        config(['comprobantes.tasa_igv' => 18.0]);

        $insumo = InsumoLacteo::factory()->create();
        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Leche fresca',
            categoria: CategoriaProductoDerivado::OTRO,
            tiempoPreparacionMinutos: 0,
            tiempoProcesoMinutos: 0,
            temperaturaConservacion: 'Refrigerada',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 1.0]],
        );
        $producto = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $receta->id,
            precioUnitario: 3.0,
            precioMayorista: 2.5,
            cantidadMinimaMayorista: 10,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );
        app(ProductoVentaRepositorio::class)->guardar(
            app(ProductoVentaRepositorio::class)->buscarPorId($producto->id)->conStockPropio(1000),
        );
        $productoId = $producto->id;
        $usuario = Usuario::factory()->create();

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 2]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        config(['comprobantes.tasa_igv' => 30.0]);

        $lineaPersistida = LineaVenta::where('venta_id', $venta->id)->firstOrFail();
        $this->assertSame(18.0, (float) $lineaPersistida->tasa_igv);
    }

    public function test_emisor_sin_configurar_muestra_el_aviso_pendiente(): void
    {
        $productoId = $this->configurarLecheFresca();
        $usuario = Usuario::factory()->create();

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 2]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $html = $this->renderComprobante(VentaEloquent::findOrFail($venta->id), null, null, null);

        $this->assertStringContainsString('DATOS DEL EMISOR PENDIENTES DE CONFIGURAR', $html);
    }

    public function test_emisor_configurado_muestra_sus_datos_reales(): void
    {
        $productoId = $this->configurarLecheFresca();
        $usuario = Usuario::factory()->create();

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 2]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $html = $this->renderComprobante(
            VentaEloquent::findOrFail($venta->id),
            'Municipalidad de Huata',
            '20123456789',
            'Plaza de Armas s/n, Huata, Puno',
        );

        $this->assertStringNotContainsString('DATOS DEL EMISOR PENDIENTES DE CONFIGURAR', $html);
        $this->assertStringContainsString('Municipalidad de Huata', $html);
        $this->assertStringContainsString('20123456789', $html);
    }

    public function test_comprobante_anulado_contiene_el_sello_y_el_motivo(): void
    {
        $productoId = $this->configurarLecheFresca();
        $usuario = Usuario::factory()->create();

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 2]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        app(AnularVenta::class)->ejecutar($venta->id, 'El cliente devolvió el producto', $usuario->id, now()->toImmutable());

        $html = $this->renderComprobante(VentaEloquent::findOrFail($venta->id), null, null, null);

        $this->assertStringContainsString('ANULADA', $html);
        $this->assertStringContainsString('El cliente devolvió el producto', $html);
    }

    public function test_comprobante_vigente_no_contiene_el_sello_anulada(): void
    {
        $productoId = $this->configurarLecheFresca();
        $usuario = Usuario::factory()->create();

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 2]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $html = $this->renderComprobante(VentaEloquent::findOrFail($venta->id), null, null, null);

        $this->assertStringNotContainsString('ANULADA', $html);
    }

    public function test_una_venta_registrada_un_miercoles_por_la_noche_hora_lima_muestra_esa_fecha_no_la_del_dia_siguiente(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-23 20:00:00', 'America/Lima'));

        $productoId = $this->configurarLecheFresca();
        $usuario = Usuario::factory()->create();

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $productoId, 'cantidad' => 2]],
            fecha: now()->toImmutable(),
            usuarioId: $usuario->id,
        );

        $html = $this->renderComprobante(VentaEloquent::findOrFail($venta->id), null, null, null);

        $this->assertStringContainsString('23/09/2026 20:00', $html);
        $this->assertStringNotContainsString('24/09/2026', $html);
    }
}
