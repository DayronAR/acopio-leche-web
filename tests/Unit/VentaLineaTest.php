<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\TipoPrecioVenta;
use App\Domain\VentaLinea;
use PHPUnit\Framework\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): invariantes puras de
 * App\Domain\VentaLinea, sin base de datos.
 */
class VentaLineaTest extends TestCase
{
    private function linea(
        int $cantidad = 1,
        float $precioAplicado = 10.0,
        float $subtotal = 10.0,
        TipoAfectacionIgv $tipoAfectacionIgv = TipoAfectacionIgv::GRAVADO,
        float $tasaIgv = 18.0,
    ): VentaLinea {
        return new VentaLinea(
            id: 'linea-1',
            productoVentaId: 'producto-1',
            cantidad: $cantidad,
            precioAplicado: $precioAplicado,
            tipoPrecio: TipoPrecioVenta::UNITARIO,
            subtotal: $subtotal,
            tipoAfectacionIgv: $tipoAfectacionIgv,
            tasaIgv: $tasaIgv,
        );
    }

    public function test_cantidad_no_positiva_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->linea(cantidad: 0);
    }

    public function test_precio_aplicado_no_positivo_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->linea(precioAplicado: 0.0);
    }

    public function test_subtotal_no_positivo_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->linea(subtotal: 0.0);
    }

    public function test_valores_positivos_son_validos(): void
    {
        $linea = $this->linea(cantidad: 3, precioAplicado: 8.0, subtotal: 24.0);

        $this->assertSame(3, $linea->cantidad);
        $this->assertSame(24.0, $linea->subtotal);
    }

    public function test_tasa_igv_negativa_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->linea(tasaIgv: -1.0);
    }

    public function test_exonerada_con_tasa_distinta_de_cero_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->linea(tipoAfectacionIgv: TipoAfectacionIgv::EXONERADO, tasaIgv: 18.0);
    }

    public function test_exonerada_con_tasa_cero_es_valida(): void
    {
        $linea = $this->linea(tipoAfectacionIgv: TipoAfectacionIgv::EXONERADO, tasaIgv: 0.0);

        $this->assertSame(0.0, $linea->tasaIgv);
    }
}
