<?php

declare(strict_types=1);

namespace Tests\Feature\Pantallas;

use App\Application\ProduccionDerivados\RegistrarProduccionDerivado;
use App\Application\ProductosVenta\GuardarProductoVenta;
use App\Application\Recetas\GuardarReceta;
use App\Application\Ventas\RegistrarVenta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\ValueObjects\ResumenComprobante;
use App\Domain\VentaLinea as VentaLineaDominio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\LineaVenta;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Infrastructure\Persistence\Eloquent\Venta as VentaEloquent;
use App\Livewire\Ventas\Index as VentasIndex;
use Database\Seeders\SeriesComprobanteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Smoke test de las pantallas tocadas en las Fases 1-4 (insumos, recetas, productos de venta,
 * producción, ventas, comprobante PDF): que carguen sin excepciones, con datos reales que
 * ejerciten sus ramas con ID (ficha/editar), y que un rol sin acceso reciba 403 donde corresponde.
 * Complementa (no reemplaza) tests/Feature/Pantallas/RecorridoCompletoTest.php, que no incluye
 * las pantallas de Ventas ni Productos de venta.
 */
class SmokePantallasVentasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SeriesComprobanteSeeder::class);
    }

    /** @return array{admin: Usuario, insumo: InsumoLacteo, receta: object, quesoId: string, venta: object} */
    private function sembrarDatos(): array
    {
        $admin = Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
        $this->actingAs($admin);

        $insumo = InsumoLacteo::factory()->create(['precio_por_unidad' => 1.70, 'cantidad_disponible' => 100.0]);

        $receta = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Queso fresco (smoke test)',
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 30,
            tiempoProcesoMinutos: 60,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 2.5]],
        );

        $quesoId = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $receta->id,
            precioUnitario: 12.00,
            precioMayorista: 10.00,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        )->id;

        app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $receta->id, 'cantidadUnidades' => 5]],
            codigoLote: 'LOTE-SMOKE-001',
            fechaProduccion: now()->toImmutable(),
            responsableId: $admin->id,
            observaciones: null,
        );

        $venta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [['productoVentaId' => $quesoId, 'cantidad' => 1]],
            fecha: now()->toImmutable(),
            usuarioId: $admin->id,
        );

        return compact('admin', 'insumo', 'receta', 'quesoId', 'venta');
    }

    public function test_pantallas_de_insumos_cargan_sin_excepciones(): void
    {
        ['insumo' => $insumo] = $this->sembrarDatos();

        $this->get(route('insumos.index'))->assertOk();
        $this->get(route('insumos.crear'))->assertRedirect(route('insumos.index', ['crear' => 1]));
        $this->get(route('insumos.editar', $insumo->id))->assertRedirect(route('insumos.index', ['editar' => $insumo->id]));
        $this->get(route('insumos.ficha', $insumo->id))->assertOk();
    }

    public function test_pantallas_de_recetas_cargan_sin_excepciones(): void
    {
        ['receta' => $receta] = $this->sembrarDatos();

        $this->get(route('recetas.index'))->assertOk();
        $this->get(route('recetas.crear'))->assertRedirect(route('recetas.index', ['crear' => 1]));
        $this->get(route('recetas.editar', $receta->id))->assertRedirect(route('recetas.index', ['editar' => $receta->id]));
        $this->get(route('recetas.ficha', $receta->id))->assertOk();
    }

    public function test_pantalla_de_productos_de_venta_carga_sin_excepciones(): void
    {
        $this->sembrarDatos();

        $this->get(route('productos-venta.index'))->assertOk();
    }

    public function test_pantallas_de_produccion_cargan_sin_excepciones(): void
    {
        $this->sembrarDatos();

        $this->get(route('produccion-derivados.index'))->assertOk();
        $this->get(route('produccion-derivados.crear'))->assertRedirect(route('produccion-derivados.index', ['crear' => 1]));
    }

    public function test_pantallas_de_ventas_cargan_sin_excepciones(): void
    {
        $this->sembrarDatos();

        $this->get(route('ventas.index'))->assertOk();
        $this->get(route('ventas.crear'))->assertOk();
    }

    /**
     * El comprobante PDF no tiene ruta GET propia (se descarga con un método Livewire desde el
     * botón "Comprobante" del listado), así que se prueba en dos niveles:
     * 1. El método real de descarga no lanza ninguna excepción.
     * 2. La vista Blade, renderizada con una venta MIXTA (línea gravada + línea exonerada, para
     *    que el desglose de IGV tenga contenido real en ambas columnas), contiene la leyenda de
     *    documento interno y los 4 importes exactos del resumen, más la tasa de IGV aplicada.
     */
    public function test_comprobante_pdf_no_lanza_excepciones_y_el_contenido_es_correcto(): void
    {
        ['admin' => $admin, 'quesoId' => $quesoId] = $this->sembrarDatos();

        // "Leche fresca" ya no es un origen=INSUMO especial: es una receta más (1:1 con un
        // insumo), igual que Queso — necesita su propia producción antes de tener stock.
        $insumoLeche = InsumoLacteo::factory()->create(['cantidad_disponible' => 100.0]);
        $recetaLecheFresca = app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Leche fresca (smoke test)',
            categoria: CategoriaProductoDerivado::OTRO,
            tiempoPreparacionMinutos: 0,
            tiempoProcesoMinutos: 0,
            temperaturaConservacion: 'Refrigerada',
            ingredientes: [['insumoId' => $insumoLeche->id, 'cantidad' => 1.0]],
        );
        $lecheFrescaId = app(GuardarProductoVenta::class)->ejecutar(
            recetaId: $recetaLecheFresca->id,
            precioUnitario: 2.50,
            precioMayorista: 2.20,
            cantidadMinimaMayorista: 10,
            tipoAfectacionIgv: TipoAfectacionIgv::EXONERADO,
        )->id;
        app(RegistrarProduccionDerivado::class)->ejecutar(
            lineas: [['recetaId' => $recetaLecheFresca->id, 'cantidadUnidades' => 10]],
            codigoLote: 'LOTE-SMOKE-LECHE-001',
            fechaProduccion: now()->toImmutable(),
            responsableId: $admin->id,
            observaciones: null,
        );

        $ventaMixta = app(RegistrarVenta::class)->ejecutar(
            tipoDocumentoCliente: null,
            numeroDocumentoCliente: null,
            nombreCliente: null,
            direccionCliente: null,
            lineas: [
                ['productoVentaId' => $quesoId, 'cantidad' => 1],
                ['productoVentaId' => $lecheFrescaId, 'cantidad' => 4],
            ],
            fecha: now()->toImmutable(),
            usuarioId: $admin->id,
        );
        // queso: 1 x 12.00 = 12.00 GRAVADO 18% → valorVenta 10.17, igv 1.83
        // leche: 4 x 2.50 = 10.00 EXONERADO → 0 igv
        // Op. gravada 10.17 · Op. exonerada 10.00 · IGV 1.83 · Total 22.00

        // 1. El método real de Livewire no lanza ninguna excepción.
        Livewire::test(VentasIndex::class)
            ->call('descargarComprobante', $ventaMixta->id);

        // 2. Contenido exacto de la vista.
        $venta = VentaEloquent::with(['lineas.productoVenta', 'usuario', 'usuarioAnulacion'])->findOrFail($ventaMixta->id);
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
        $resumen = ResumenComprobante::desde($lineasDominio);

        $html = view('ventas.pdf.comprobante', [
            'venta' => $venta,
            'resumen' => $resumen,
            'emisorRazonSocial' => null,
            'emisorRuc' => null,
            'emisorDireccion' => null,
        ])->render();

        $this->assertSame(10.17, $resumen->operacionGravada);
        $this->assertSame(10.00, $resumen->operacionExonerada);
        $this->assertSame(1.83, $resumen->igv);
        $this->assertSame(22.00, $resumen->total);
        $this->assertSame(18.0, $resumen->tasaGravadaAplicada);

        $this->assertStringContainsString('DOCUMENTO INTERNO — NO VÁLIDO COMO COMPROBANTE TRIBUTARIO', $html);
        $this->assertStringContainsString('S/ 10.17', $html);
        $this->assertStringContainsString('S/ 10.00', $html);
        $this->assertStringContainsString('S/ 1.83', $html);
        $this->assertStringContainsString('S/ 22.00', $html);
        $this->assertStringContainsString('18', $html); // tasa aplicada (IGV (18%))
    }

    public function test_rol_no_autorizado_recibe_403_en_productos_venta_y_ventas(): void
    {
        $this->sembrarDatos(); // crea y autentica un ADMINISTRADOR; lo reemplazamos abajo

        $acopiador = Usuario::factory()->acopiador()->create();
        $this->actingAs($acopiador);

        $this->get(route('productos-venta.index'))->assertForbidden();
        $this->get(route('ventas.index'))->assertForbidden();
        $this->get(route('ventas.crear'))->assertForbidden();
    }
}
