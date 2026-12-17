<?php

declare(strict_types=1);

namespace Tests\Feature\Inventario;

use App\Application\Inventario\RegistrarAjusteInventario;
use App\Domain\Enums\TipoAjusteInventario;
use App\Domain\Exceptions\AjusteDejariaStockNegativoException;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\MovimientoInsumo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): un ajuste de inventario
 * puede sumar o restar stock (conteo físico en cualquier sentido; merma/vencimiento siempre
 * restan), nunca deja el stock negativo, y siempre exige un motivo.
 */
class RegistrarAjusteInventarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_ajuste_negativo_resta_stock_y_no_toca_el_precio(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 100.0, 'precio_por_unidad' => 2.0]);
        $usuario = Usuario::factory()->create();

        app(RegistrarAjusteInventario::class)->ejecutar(
            insumoId: $insumo->id,
            tipoAjuste: TipoAjusteInventario::MERMA,
            cantidadAjuste: -15.0,
            motivo: 'Se derramó parte del envase',
            usuarioId: $usuario->id,
            fecha: now()->toImmutable(),
        );

        $insumo->refresh();
        $this->assertSame(85.0, (float) $insumo->cantidad_disponible);
        $this->assertSame(2.0, (float) $insumo->precio_por_unidad);

        $movimiento = MovimientoInsumo::where('insumo_id', $insumo->id)->where('tipo', 'AJUSTE')->firstOrFail();
        $this->assertSame(15.0, (float) $movimiento->cantidad);
        $this->assertFalse((bool) $movimiento->ajuste_es_incremento);
        $this->assertSame('MERMA', $movimiento->tipo_ajuste->value);
        $this->assertSame('Se derramó parte del envase', $movimiento->motivo_ajuste);
    }

    public function test_ajuste_positivo_suma_stock(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 100.0]);
        $usuario = Usuario::factory()->create();

        app(RegistrarAjusteInventario::class)->ejecutar(
            insumoId: $insumo->id,
            tipoAjuste: TipoAjusteInventario::CONTEO_FISICO,
            cantidadAjuste: 8.0,
            motivo: 'El conteo físico encontró más de lo registrado',
            usuarioId: $usuario->id,
            fecha: now()->toImmutable(),
        );

        $this->assertSame(108.0, (float) $insumo->refresh()->cantidad_disponible);

        $movimiento = MovimientoInsumo::where('insumo_id', $insumo->id)->where('tipo', 'AJUSTE')->firstOrFail();
        $this->assertTrue((bool) $movimiento->ajuste_es_incremento);
    }

    public function test_ajuste_que_dejaria_el_stock_negativo_es_rechazado(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 10.0]);
        $usuario = Usuario::factory()->create();

        $this->expectException(AjusteDejariaStockNegativoException::class);

        app(RegistrarAjusteInventario::class)->ejecutar(
            insumoId: $insumo->id,
            tipoAjuste: TipoAjusteInventario::MERMA,
            cantidadAjuste: -15.0,
            motivo: 'Merma grande',
            usuarioId: $usuario->id,
            fecha: now()->toImmutable(),
        );
    }

    public function test_ajuste_que_dejaria_el_stock_negativo_no_descuenta_nada(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 10.0]);
        $usuario = Usuario::factory()->create();

        try {
            app(RegistrarAjusteInventario::class)->ejecutar(
                insumoId: $insumo->id,
                tipoAjuste: TipoAjusteInventario::MERMA,
                cantidadAjuste: -15.0,
                motivo: 'Merma grande',
                usuarioId: $usuario->id,
                fecha: now()->toImmutable(),
            );
        } catch (AjusteDejariaStockNegativoException) {
            // esperado
        }

        $this->assertSame(10.0, (float) $insumo->refresh()->cantidad_disponible);
        $this->assertSame(0, MovimientoInsumo::where('insumo_id', $insumo->id)->count());
    }

    public function test_ajuste_de_cantidad_cero_es_rechazado(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 10.0]);
        $usuario = Usuario::factory()->create();

        $this->expectException(\InvalidArgumentException::class);

        app(RegistrarAjusteInventario::class)->ejecutar(
            insumoId: $insumo->id,
            tipoAjuste: TipoAjusteInventario::CONTEO_FISICO,
            cantidadAjuste: 0.0,
            motivo: 'Motivo',
            usuarioId: $usuario->id,
            fecha: now()->toImmutable(),
        );
    }

    public function test_motivo_vacio_es_rechazado(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 10.0]);
        $usuario = Usuario::factory()->create();

        $this->expectException(\InvalidArgumentException::class);

        app(RegistrarAjusteInventario::class)->ejecutar(
            insumoId: $insumo->id,
            tipoAjuste: TipoAjusteInventario::CONTEO_FISICO,
            cantidadAjuste: 5.0,
            motivo: '   ',
            usuarioId: $usuario->id,
            fecha: now()->toImmutable(),
        );
    }
}
