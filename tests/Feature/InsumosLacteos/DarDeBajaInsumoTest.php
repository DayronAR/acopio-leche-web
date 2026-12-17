<?php

declare(strict_types=1);

namespace Tests\Feature\InsumosLacteos;

use App\Application\InsumosLacteos\DarDeBajaInsumo;
use App\Application\Recetas\GuardarReceta;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\TipoEventoInsumo;
use App\Domain\Exceptions\ConfirmacionStockRequeridaException;
use App\Domain\Exceptions\InsumoEnRecetasActivasException;
use App\Domain\Exceptions\TransicionEstadoInsumoInvalidaException;
use App\Infrastructure\Persistence\Eloquent\EventoEstadoInsumo;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DarDeBajaInsumoTest extends TestCase
{
    use RefreshDatabase;

    public function test_bloquea_la_baja_si_el_insumo_esta_en_una_receta_activa(): void
    {
        $insumo = InsumoLacteo::factory()->create();

        app(GuardarReceta::class)->ejecutar(
            id: null,
            nombreProducto: 'Yogurt natural',
            categoria: CategoriaProductoDerivado::YOGUR,
            tiempoPreparacionMinutos: 15,
            tiempoProcesoMinutos: 45,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [['insumoId' => $insumo->id, 'cantidad' => 2.0]],
        );

        $usuario = Usuario::factory()->create();

        try {
            app(DarDeBajaInsumo::class)->ejecutar($insumo->id, $usuario->id);
            $this->fail('Se esperaba InsumoEnRecetasActivasException.');
        } catch (InsumoEnRecetasActivasException $e) {
            $this->assertStringContainsString('Yogurt natural', $e->getMessage());
        }

        $this->assertTrue((bool) $insumo->refresh()->activo);
        $this->assertSame(0, EventoEstadoInsumo::count());
    }

    public function test_bloquea_la_baja_de_un_insumo_ya_inactivo(): void
    {
        $insumo = InsumoLacteo::factory()->create(['activo' => false]);
        $usuario = Usuario::factory()->create();

        $this->expectException(TransicionEstadoInsumoInvalidaException::class);

        app(DarDeBajaInsumo::class)->ejecutar($insumo->id, $usuario->id);
    }

    public function test_exige_confirmacion_explicita_si_el_insumo_tiene_stock(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 12.5]);
        $usuario = Usuario::factory()->create();

        try {
            app(DarDeBajaInsumo::class)->ejecutar($insumo->id, $usuario->id);
            $this->fail('Se esperaba ConfirmacionStockRequeridaException.');
        } catch (ConfirmacionStockRequeridaException $e) {
            $this->assertSame(12.5, $e->cantidadDisponible);
        }

        $this->assertTrue((bool) $insumo->refresh()->activo);

        // No debe generar ningún ajuste de stock: la baja no toca cantidadDisponible.
        app(DarDeBajaInsumo::class)->ejecutar($insumo->id, $usuario->id, confirmarConStock: true);

        $this->assertFalse((bool) $insumo->refresh()->activo);
        $this->assertSame(12.5, (float) $insumo->cantidad_disponible);
    }

    public function test_da_de_baja_sin_pedir_confirmacion_si_no_hay_stock(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 0.0]);
        $usuario = Usuario::factory()->create();

        app(DarDeBajaInsumo::class)->ejecutar($insumo->id, $usuario->id);

        $this->assertFalse((bool) $insumo->refresh()->activo);
    }

    public function test_registra_un_evento_de_auditoria_con_el_usuario_autenticado(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 0.0]);
        $usuario = Usuario::factory()->create();

        app(DarDeBajaInsumo::class)->ejecutar($insumo->id, $usuario->id);

        $evento = EventoEstadoInsumo::where('insumo_id', $insumo->id)->firstOrFail();
        $this->assertSame(TipoEventoInsumo::BAJA, $evento->tipo);
        $this->assertSame($usuario->id, $evento->usuario_id);
        $this->assertNotNull($evento->fecha);
    }
}
