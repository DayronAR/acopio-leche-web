<?php

declare(strict_types=1);

namespace Tests\Feature\InsumosLacteos;

use App\Application\InsumosLacteos\CrearInsumoLacteo;
use App\Application\InsumosLacteos\DarDeBajaInsumo;
use App\Application\InsumosLacteos\RegistrarIngresoDesdeAcopio;
use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Enums\UnidadMedida;
use App\Domain\Exceptions\InsumoInactivoException;
use App\Domain\Exceptions\InsumoOrigenIncorrectoException;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\MovimientoInsumo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): la leche (origen ACOPIO)
 * entra por este caso de uso, no por Compras — el precio REEMPLAZA al vigente en vez de
 * recalcular un promedio ponderado.
 */
class RegistrarIngresoDesdeAcopioTest extends TestCase
{
    use RefreshDatabase;

    private function crearInsumoAcopio(float $cantidadInicial, float $precioInicial): string
    {
        return app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Leche cruda',
            unidadMedida: UnidadMedida::LITRO,
            precioPorUnidad: $precioInicial,
            stockMinimo: 10,
            cantidadInicial: $cantidadInicial,
            origenIngreso: OrigenIngresoInsumo::ACOPIO,
        )->id;
    }

    public function test_el_ingreso_reemplaza_el_precio_en_vez_de_promediar(): void
    {
        $insumoId = $this->crearInsumoAcopio(cantidadInicial: 100, precioInicial: 1.70);

        app(RegistrarIngresoDesdeAcopio::class)->ejecutar(
            insumoId: $insumoId,
            cantidad: 50,
            precioUnitario: 1.80,
            fecha: now()->toImmutable(),
        );

        $insumo = InsumoLacteo::find($insumoId);
        $this->assertSame(150.0, (float) $insumo->cantidad_disponible);
        $this->assertSame(1.80, (float) $insumo->precio_por_unidad); // reemplaza, no promedia

        $movimiento = MovimientoInsumo::where('insumo_id', $insumoId)->where('tipo', 'INGRESO_ACOPIO')->firstOrFail();
        $this->assertSame(50.0, (float) $movimiento->cantidad);
    }

    public function test_rechaza_un_insumo_de_origen_compra(): void
    {
        $insumoId = app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Cuajo en polvo',
            unidadMedida: UnidadMedida::GRAMO,
            precioPorUnidad: 0.80,
            stockMinimo: 5,
            cantidadInicial: 50,
            origenIngreso: OrigenIngresoInsumo::COMPRA,
        )->id;

        $this->expectException(InsumoOrigenIncorrectoException::class);

        app(RegistrarIngresoDesdeAcopio::class)->ejecutar(
            insumoId: $insumoId,
            cantidad: 10,
            precioUnitario: 1.00,
            fecha: now()->toImmutable(),
        );
    }

    public function test_rechaza_un_insumo_dado_de_baja(): void
    {
        $insumoId = $this->crearInsumoAcopio(cantidadInicial: 100, precioInicial: 1.70);
        $usuario = Usuario::factory()->create();
        app(DarDeBajaInsumo::class)->ejecutar($insumoId, $usuario->id, confirmarConStock: true);

        $this->expectException(InsumoInactivoException::class);

        app(RegistrarIngresoDesdeAcopio::class)->ejecutar(
            insumoId: $insumoId,
            cantidad: 10,
            precioUnitario: 1.80,
            fecha: now()->toImmutable(),
        );
    }
}
