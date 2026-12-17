<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Enums\EstadoProductoVenta;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\TipoPrecioVenta;
use App\Domain\Enums\UnidadMedida;
use App\Domain\Exceptions\ProductoVentaNoConfiguradoException;
use App\Domain\ProductoVenta;
use PHPUnit\Framework\TestCase;

/** Invariantes puras de App\Domain\ProductoVenta, sin base de datos. */
class ProductoVentaTest extends TestCase
{
    private function productoConfigurado(
        float $precioUnitario = 10.0,
        float $precioMayorista = 8.0,
        int $cantidadMinimaMayorista = 5,
        ?TipoAfectacionIgv $tipoAfectacionIgv = TipoAfectacionIgv::GRAVADO,
    ): ProductoVenta {
        return new ProductoVenta(
            id: 'p-1',
            nombre: 'Queso',
            unidadMedida: UnidadMedida::UNIDAD,
            estado: EstadoProductoVenta::CONFIGURADO,
            recetaId: 'receta-1',
            stockPropio: 100,
            precioUnitario: $precioUnitario,
            precioMayorista: $precioMayorista,
            cantidadMinimaMayorista: $cantidadMinimaMayorista,
            tipoAfectacionIgv: $tipoAfectacionIgv,
        );
    }

    public function test_pendiente_sin_precios_es_valido(): void
    {
        $producto = new ProductoVenta(
            id: 'p-1',
            nombre: 'Queso',
            unidadMedida: UnidadMedida::UNIDAD,
            estado: EstadoProductoVenta::PENDIENTE_CONFIGURACION,
            recetaId: 'receta-1',
            stockPropio: 0,
            precioUnitario: null,
            precioMayorista: null,
            cantidadMinimaMayorista: null,
            tipoAfectacionIgv: null,
        );

        $this->assertFalse($producto->esVendible());
    }

    public function test_rechaza_stock_propio_negativo(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ProductoVenta(
            id: 'p-1',
            nombre: 'Queso',
            unidadMedida: UnidadMedida::UNIDAD,
            estado: EstadoProductoVenta::PENDIENTE_CONFIGURACION,
            recetaId: 'receta-1',
            stockPropio: -1,
            precioUnitario: null,
            precioMayorista: null,
            cantidadMinimaMayorista: null,
            tipoAfectacionIgv: null,
        );
    }

    public function test_rechaza_configurado_sin_precio_unitario(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ProductoVenta(
            id: 'p-1',
            nombre: 'Queso',
            unidadMedida: UnidadMedida::UNIDAD,
            estado: EstadoProductoVenta::CONFIGURADO,
            recetaId: 'receta-1',
            stockPropio: 100,
            precioUnitario: null,
            precioMayorista: 8.0,
            cantidadMinimaMayorista: 5,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
        );
    }

    public function test_rechaza_configurado_con_precio_mayorista_mayor_o_igual_al_unitario(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->productoConfigurado(precioUnitario: 10.0, precioMayorista: 10.0);
    }

    public function test_rechaza_configurado_con_cantidad_minima_mayorista_menor_a_dos(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->productoConfigurado(cantidadMinimaMayorista: 1);
    }

    public function test_rechaza_configurado_sin_tipo_afectacion_igv(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->productoConfigurado(tipoAfectacionIgv: null);
    }

    public function test_precio_bajo_el_minimo_usa_unitario_y_en_el_minimo_usa_mayorista(): void
    {
        $producto = $this->productoConfigurado(precioUnitario: 10.0, precioMayorista: 8.0, cantidadMinimaMayorista: 5);

        $bajoElMinimo = $producto->precioParaCantidad(4);
        $this->assertSame(10.0, $bajoElMinimo->precio);
        $this->assertSame(TipoPrecioVenta::UNITARIO, $bajoElMinimo->tipo);

        $enElMinimo = $producto->precioParaCantidad(5);
        $this->assertSame(8.0, $enElMinimo->precio);
        $this->assertSame(TipoPrecioVenta::MAYORISTA, $enElMinimo->tipo);
    }

    public function test_vender_un_producto_pendiente_lanza_excepcion(): void
    {
        $producto = new ProductoVenta(
            id: 'p-1',
            nombre: 'Queso',
            unidadMedida: UnidadMedida::UNIDAD,
            estado: EstadoProductoVenta::PENDIENTE_CONFIGURACION,
            recetaId: 'receta-1',
            stockPropio: 0,
            precioUnitario: null,
            precioMayorista: null,
            cantidadMinimaMayorista: null,
            tipoAfectacionIgv: null,
        );

        $this->expectException(ProductoVentaNoConfiguradoException::class);

        $producto->precioParaCantidad(1);
    }
}
