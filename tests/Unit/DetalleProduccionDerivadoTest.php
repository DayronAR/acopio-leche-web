<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\ConsumoInsumoProduccion;
use App\Domain\DetalleProduccionDerivado;
use PHPUnit\Framework\TestCase;

/**
 * EXTENSIÓN CONFIRMADA (Fase 1.5, pedida por el interesado): cantidadUnidadesProducidas es un
 * entero (sin decimales, ver App\Application\ProduccionDerivados\RegistrarProduccionDerivado),
 * con mínimo 1 — validado en el dominio, no solo en el formulario.
 */
class DetalleProduccionDerivadoTest extends TestCase
{
    private function consumo(): ConsumoInsumoProduccion
    {
        return new ConsumoInsumoProduccion(
            id: 'c-1',
            insumoId: 'i-1',
            cantidadConsumida: 2.5,
            costoUnitarioAlMomento: 1.7,
        );
    }

    public function test_rechaza_cantidad_de_unidades_producidas_menor_a_uno(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new DetalleProduccionDerivado(
            id: 'd-1',
            recetaId: 'r-1',
            cantidadUnidadesProducidas: 0,
            costoTotal: 10.0,
            consumos: [$this->consumo()],
            anulada: false,
        );
    }

    public function test_acepta_cantidad_de_unidades_producidas_igual_a_uno(): void
    {
        $linea = new DetalleProduccionDerivado(
            id: 'd-1',
            recetaId: 'r-1',
            cantidadUnidadesProducidas: 1,
            costoTotal: 10.0,
            consumos: [$this->consumo()],
            anulada: false,
        );

        $this->assertSame(1, $linea->cantidadUnidadesProducidas);
    }

    public function test_rechaza_costo_total_negativo(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new DetalleProduccionDerivado(
            id: 'd-1',
            recetaId: 'r-1',
            cantidadUnidadesProducidas: 1,
            costoTotal: -0.01,
            consumos: [$this->consumo()],
            anulada: false,
        );
    }

    public function test_rechaza_una_linea_sin_ningun_consumo_de_insumo(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new DetalleProduccionDerivado(
            id: 'd-1',
            recetaId: 'r-1',
            cantidadUnidadesProducidas: 1,
            costoTotal: 10.0,
            consumos: [],
            anulada: false,
        );
    }

    public function test_con_anulacion_marca_anulada_sin_cambiar_el_resto(): void
    {
        $linea = new DetalleProduccionDerivado(
            id: 'd-1',
            recetaId: 'r-1',
            cantidadUnidadesProducidas: 5,
            costoTotal: 12.5,
            consumos: [$this->consumo()],
            anulada: false,
        );

        $anulada = $linea->conAnulacion();

        $this->assertTrue($anulada->anulada);
        $this->assertFalse($linea->anulada);
        $this->assertSame($linea->id, $anulada->id);
        $this->assertSame($linea->recetaId, $anulada->recetaId);
        $this->assertSame($linea->cantidadUnidadesProducidas, $anulada->cantidadUnidadesProducidas);
        $this->assertSame($linea->costoTotal, $anulada->costoTotal);
        $this->assertSame($linea->consumos, $anulada->consumos);
    }
}
