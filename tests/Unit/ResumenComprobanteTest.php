<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\TipoPrecioVenta;
use App\Domain\ValueObjects\ResumenComprobante;
use App\Domain\VentaLinea;
use PHPUnit\Framework\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): invariantes puras de
 * App\Domain\ValueObjects\ResumenComprobante, sin base de datos — el punto crítico es que
 * operacionGravada + operacionExonerada + igv === total SIEMPRE, incluso con redondeos difíciles,
 * porque igv se define como el residuo (subtotal - valorVenta), nunca con una fórmula propia.
 */
class ResumenComprobanteTest extends TestCase
{
    private function linea(float $subtotal, TipoAfectacionIgv $tipo, float $tasaIgv): VentaLinea
    {
        return new VentaLinea(
            id: 'linea',
            productoVentaId: 'producto',
            cantidad: 1,
            precioAplicado: $subtotal,
            tipoPrecio: TipoPrecioVenta::UNITARIO,
            subtotal: $subtotal,
            tipoAfectacionIgv: $tipo,
            tasaIgv: $tasaIgv,
        );
    }

    public function test_venta_mixta_leche_exonerada_y_queso_gravado_cuadra_exacto(): void
    {
        $lineas = [
            $this->linea(3.0, TipoAfectacionIgv::EXONERADO, 0.0), // leche fresca
            $this->linea(20.0, TipoAfectacionIgv::GRAVADO, 18.0), // queso
        ];

        $resumen = ResumenComprobante::desde($lineas);

        $this->assertSame(16.95, $resumen->operacionGravada);
        $this->assertSame(3.0, $resumen->operacionExonerada);
        $this->assertSame(3.05, $resumen->igv);
        $this->assertSame(23.0, $resumen->total);
        $this->assertEqualsWithDelta(
            $resumen->total,
            $resumen->operacionGravada + $resumen->operacionExonerada + $resumen->igv,
            0.0001,
        );
    }

    public function test_caso_de_redondeo_dificil_el_total_es_la_suma_exacta_de_subtotales(): void
    {
        // 3 quesos a S/ 12.00 y 1 a S/ 10.99, todos GRAVADO al 18%.
        $lineas = [
            $this->linea(12.00, TipoAfectacionIgv::GRAVADO, 18.0),
            $this->linea(12.00, TipoAfectacionIgv::GRAVADO, 18.0),
            $this->linea(12.00, TipoAfectacionIgv::GRAVADO, 18.0),
            $this->linea(10.99, TipoAfectacionIgv::GRAVADO, 18.0),
        ];

        $resumen = ResumenComprobante::desde($lineas);

        $this->assertSame(46.99, $resumen->total);
        $this->assertEqualsWithDelta(
            $resumen->total,
            $resumen->operacionGravada + $resumen->operacionExonerada + $resumen->igv,
            0.0001,
        );
    }

    /**
     * Caso adversarial que distingue "igv = residuo" de una fórmula alternativa aparentemente
     * razonable (igv = valorVenta × tasa/100, calculado por separado en vez de como residuo): con
     * estos montos, ambas fórmulas redondean distinto al segundo decimal — solo el residuo cumple
     * el invariante operacionGravada + igv === total de forma exacta.
     */
    public function test_caso_adversarial_donde_una_formula_de_igv_independiente_fallaria(): void
    {
        $lineas = [
            $this->linea(7.77, TipoAfectacionIgv::GRAVADO, 18.0),
            $this->linea(3.33, TipoAfectacionIgv::GRAVADO, 18.0),
            $this->linea(2.22, TipoAfectacionIgv::GRAVADO, 18.0),
            $this->linea(1.11, TipoAfectacionIgv::GRAVADO, 18.0),
            $this->linea(0.99, TipoAfectacionIgv::GRAVADO, 18.0),
        ];

        $resumen = ResumenComprobante::desde($lineas);

        $this->assertSame(13.06, $resumen->operacionGravada);
        $this->assertSame(2.36, $resumen->igv);
        $this->assertSame(15.42, $resumen->total);
    }

    public function test_solo_exonerado_no_genera_igv(): void
    {
        $resumen = ResumenComprobante::desde([$this->linea(15.0, TipoAfectacionIgv::EXONERADO, 0.0)]);

        $this->assertSame(0.0, $resumen->igv);
        $this->assertSame(0.0, $resumen->operacionGravada);
        $this->assertSame(15.0, $resumen->operacionExonerada);
        $this->assertSame(15.0, $resumen->total);
    }

    public function test_sin_lineas_da_ceros(): void
    {
        $resumen = ResumenComprobante::desde([]);

        $this->assertSame(0.0, $resumen->operacionGravada);
        $this->assertSame(0.0, $resumen->operacionExonerada);
        $this->assertSame(0.0, $resumen->igv);
        $this->assertSame(0.0, $resumen->total);
    }
}
