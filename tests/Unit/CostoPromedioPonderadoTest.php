<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\ValueObjects\CostoPromedioPonderado;
use PHPUnit\Framework\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): fórmula pura del costo
 * promedio ponderado, sin base de datos.
 */
class CostoPromedioPonderadoTest extends TestCase
{
    public function test_promedio_con_cantidad_actual_en_cero_usa_directo_el_precio_nuevo(): void
    {
        $resultado = CostoPromedioPonderado::calcular(cantidadActual: 0.0, precioActual: 0.0, cantidadNueva: 30.0, precioNuevo: 1.0);

        $this->assertSame(1.0, $resultado);
    }

    public function test_promedio_ponderado_exacto(): void
    {
        // 50 a 0.80 + 30 a 1.00 = (40 + 30) / 80 = 0.875
        $resultado = CostoPromedioPonderado::calcular(cantidadActual: 50.0, precioActual: 0.80, cantidadNueva: 30.0, precioNuevo: 1.00);

        $this->assertSame(0.875, $resultado);
    }

    public function test_cantidad_nueva_no_positiva_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        CostoPromedioPonderado::calcular(cantidadActual: 10.0, precioActual: 1.0, cantidadNueva: 0.0, precioNuevo: 1.0);
    }
}
