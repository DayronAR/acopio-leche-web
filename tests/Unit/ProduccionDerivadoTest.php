<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\ConsumoInsumoProduccion;
use App\Domain\DetalleProduccionDerivado;
use App\Domain\ProduccionDerivado;
use PHPUnit\Framework\TestCase;

/**
 * EXTENSIÓN CONFIRMADA (Fase 3, pedida por el interesado): una producción es el lote del día
 * completo, con una o más líneas (una por receta) — ver App\Domain\DetalleProduccionDerivado
 * para las invariantes propias de cada línea (cantidad mínima, costo, consumos).
 */
class ProduccionDerivadoTest extends TestCase
{
    private function linea(string $id = 'd-1', string $recetaId = 'r-1', bool $anulada = false): DetalleProduccionDerivado
    {
        return new DetalleProduccionDerivado(
            id: $id,
            recetaId: $recetaId,
            cantidadUnidadesProducidas: 10,
            costoTotal: 25.0,
            consumos: [new ConsumoInsumoProduccion(
                id: "c-{$id}",
                insumoId: 'i-1',
                cantidadConsumida: 5,
                costoUnitarioAlMomento: 2.5,
            )],
            anulada: $anulada,
        );
    }

    public function test_rechaza_una_produccion_sin_ninguna_linea_en_el_detalle(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ProduccionDerivado(
            id: 'p-1',
            codigoLote: 'LOTE-001',
            fechaProduccion: new \DateTimeImmutable,
            responsableId: 'u-1',
            observaciones: null,
            detalle: [],
        );
    }

    public function test_rechaza_la_misma_receta_repetida_en_el_detalle(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ProduccionDerivado(
            id: 'p-1',
            codigoLote: 'LOTE-001',
            fechaProduccion: new \DateTimeImmutable,
            responsableId: 'u-1',
            observaciones: null,
            detalle: [
                $this->linea(id: 'd-1', recetaId: 'r-1'),
                $this->linea(id: 'd-2', recetaId: 'r-1'),
            ],
        );
    }

    public function test_acepta_varias_lineas_con_recetas_distintas(): void
    {
        $produccion = new ProduccionDerivado(
            id: 'p-1',
            codigoLote: 'LOTE-001',
            fechaProduccion: new \DateTimeImmutable,
            responsableId: 'u-1',
            observaciones: null,
            detalle: [
                $this->linea(id: 'd-1', recetaId: 'r-1'),
                $this->linea(id: 'd-2', recetaId: 'r-2'),
            ],
        );

        $this->assertCount(2, $produccion->detalle);
    }

    public function test_observaciones_es_opcional(): void
    {
        $produccion = new ProduccionDerivado(
            id: 'p-1',
            codigoLote: 'LOTE-001',
            fechaProduccion: new \DateTimeImmutable,
            responsableId: 'u-1',
            observaciones: null,
            detalle: [$this->linea()],
        );

        $this->assertNull($produccion->observaciones);
    }

    public function test_esta_completamente_anulada_es_falso_si_alguna_linea_sigue_vigente(): void
    {
        $produccion = new ProduccionDerivado(
            id: 'p-1',
            codigoLote: 'LOTE-001',
            fechaProduccion: new \DateTimeImmutable,
            responsableId: 'u-1',
            observaciones: null,
            detalle: [
                $this->linea(id: 'd-1', recetaId: 'r-1', anulada: true),
                $this->linea(id: 'd-2', recetaId: 'r-2', anulada: false),
            ],
        );

        $this->assertFalse($produccion->estaCompletamenteAnulada());
    }

    public function test_esta_completamente_anulada_es_verdadero_si_todas_las_lineas_estan_anuladas(): void
    {
        $produccion = new ProduccionDerivado(
            id: 'p-1',
            codigoLote: 'LOTE-001',
            fechaProduccion: new \DateTimeImmutable,
            responsableId: 'u-1',
            observaciones: null,
            detalle: [
                $this->linea(id: 'd-1', recetaId: 'r-1', anulada: true),
                $this->linea(id: 'd-2', recetaId: 'r-2', anulada: true),
            ],
        );

        $this->assertTrue($produccion->estaCompletamenteAnulada());
    }
}
