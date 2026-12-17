<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\UbicacionProveedor;
use PHPUnit\Framework\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): invariantes de dominio
 * de UbicacionProveedor — rango de coordenadas y nombre obligatorio.
 */
class UbicacionProveedorTest extends TestCase
{
    private function crear(float $latitud = -15.75, float $longitud = -69.95): UbicacionProveedor
    {
        return new UbicacionProveedor(
            id: 'ubicacion-1',
            proveedorId: 'proveedor-1',
            nombre: 'Estancia temporada seca',
            latitud: $latitud,
            longitud: $longitud,
            referencia: null,
            actual: true,
        );
    }

    public function test_coordenadas_dentro_de_rango_son_aceptadas(): void
    {
        $ubicacion = $this->crear(-90.0, -180.0);
        $this->assertSame(-90.0, $ubicacion->latitud);

        $ubicacion = $this->crear(90.0, 180.0);
        $this->assertSame(180.0, $ubicacion->longitud);
    }

    public function test_latitud_fuera_de_rango_es_rechazada(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->crear(latitud: 90.1);
    }

    public function test_latitud_fuera_de_rango_negativo_es_rechazada(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->crear(latitud: -90.1);
    }

    public function test_longitud_fuera_de_rango_es_rechazada(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->crear(longitud: 180.1);
    }

    public function test_nombre_vacio_es_rechazado(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new UbicacionProveedor(
            id: 'ubicacion-1',
            proveedorId: 'proveedor-1',
            nombre: '   ',
            latitud: -15.75,
            longitud: -69.95,
            referencia: null,
            actual: true,
        );
    }

    public function test_como_actual_marca_actual_sin_alterar_lo_demas(): void
    {
        $ubicacion = $this->crear();
        $sinActual = $ubicacion->sinSerActual();

        $this->assertFalse($sinActual->actual);
        $this->assertTrue($sinActual->activa);

        $actual = $sinActual->comoActual();
        $this->assertTrue($actual->actual);
    }

    public function test_dada_de_baja_desactiva_y_deja_de_ser_actual(): void
    {
        $ubicacion = $this->crear();
        $baja = $ubicacion->dadaDeBaja();

        $this->assertFalse($baja->activa);
        $this->assertFalse($baja->actual);
    }
}
