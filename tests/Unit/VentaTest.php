<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\TipoComprobante;
use App\Domain\Enums\TipoDocumentoCliente;
use App\Domain\Enums\TipoPrecioVenta;
use App\Domain\Venta;
use App\Domain\VentaLinea;
use PHPUnit\Framework\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): invariantes puras de
 * App\Domain\Venta, sin base de datos — umbral de "cliente varios", formato de documento y
 * consistencia de los datos de anulación.
 *
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): también cubre la
 * consistencia tipoComprobante/serie con el documento del cliente.
 */
class VentaTest extends TestCase
{
    private function linea(float $subtotal = 10.0): VentaLinea
    {
        return new VentaLinea(
            id: 'linea-1',
            productoVentaId: 'producto-1',
            cantidad: 1,
            precioAplicado: $subtotal,
            tipoPrecio: TipoPrecioVenta::UNITARIO,
            subtotal: $subtotal,
            tipoAfectacionIgv: TipoAfectacionIgv::GRAVADO,
            tasaIgv: 18.0,
        );
    }

    /** @param list<VentaLinea> $lineas */
    private function venta(
        ?TipoDocumentoCliente $tipoDocumentoCliente = null,
        ?string $numeroDocumentoCliente = null,
        ?string $nombreCliente = null,
        ?string $direccionCliente = null,
        ?array $lineas = null,
        float $total = 10.0,
        bool $anulada = false,
        string $usuarioId = 'usuario-1',
        ?string $motivoAnulacion = null,
        ?string $usuarioAnulacionId = null,
        ?\DateTimeImmutable $fechaAnulacion = null,
        ?TipoComprobante $tipoComprobante = null,
        ?string $serie = null,
        int $correlativo = 1,
    ): Venta {
        $tipoComprobante ??= $tipoDocumentoCliente === TipoDocumentoCliente::RUC
            ? TipoComprobante::FACTURA
            : TipoComprobante::BOLETA;
        $serie ??= $tipoComprobante->serie();

        return new Venta(
            id: 'venta-1',
            fecha: new \DateTimeImmutable('2026-09-21'),
            tipoDocumentoCliente: $tipoDocumentoCliente,
            numeroDocumentoCliente: $numeroDocumentoCliente,
            nombreCliente: $nombreCliente,
            direccionCliente: $direccionCliente,
            lineas: $lineas ?? [$this->linea($total)],
            total: $total,
            anulada: $anulada,
            usuarioId: $usuarioId,
            motivoAnulacion: $motivoAnulacion,
            usuarioAnulacionId: $usuarioAnulacionId,
            fechaAnulacion: $fechaAnulacion,
            tipoComprobante: $tipoComprobante,
            serie: $serie,
            correlativo: $correlativo,
        );
    }

    public function test_sin_lineas_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(lineas: []);
    }

    public function test_total_no_positivo_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(total: 0.0);
    }

    public function test_usuario_vacio_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(usuarioId: '  ');
    }

    public function test_cliente_varios_bajo_el_umbral_es_valido(): void
    {
        $venta = $this->venta(total: 699.99);

        $this->assertNull($venta->tipoDocumentoCliente);
    }

    public function test_cliente_varios_en_el_umbral_exacto_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(total: Venta::UMBRAL_CLIENTE_VARIOS);
    }

    public function test_cliente_varios_sobre_el_umbral_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(total: 700.01);
    }

    public function test_cliente_varios_con_nombre_presente_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(nombreCliente: 'Juan Pérez');
    }

    public function test_dni_con_longitud_invalida_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(
            tipoDocumentoCliente: TipoDocumentoCliente::DNI,
            numeroDocumentoCliente: '1234567',
            nombreCliente: 'Juan Pérez',
        );
    }

    public function test_dni_no_numerico_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(
            tipoDocumentoCliente: TipoDocumentoCliente::DNI,
            numeroDocumentoCliente: '1234567a',
            nombreCliente: 'Juan Pérez',
        );
    }

    public function test_ruc_con_longitud_invalida_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(
            tipoDocumentoCliente: TipoDocumentoCliente::RUC,
            numeroDocumentoCliente: '1234567890',
            nombreCliente: 'Distribuidora SAC',
        );
    }

    public function test_documento_valido_sin_nombre_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(
            tipoDocumentoCliente: TipoDocumentoCliente::DNI,
            numeroDocumentoCliente: '12345678',
            nombreCliente: null,
        );
    }

    public function test_documento_y_nombre_validos_permiten_total_sobre_el_umbral(): void
    {
        $venta = $this->venta(
            tipoDocumentoCliente: TipoDocumentoCliente::RUC,
            numeroDocumentoCliente: '12345678901',
            nombreCliente: 'Distribuidora SAC',
            total: 5000.0,
        );

        $this->assertSame('12345678901', $venta->numeroDocumentoCliente);
    }

    public function test_anulada_sin_motivo_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(anulada: true, usuarioAnulacionId: 'u-2', fechaAnulacion: new \DateTimeImmutable);
    }

    public function test_anulada_sin_usuario_anulacion_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(anulada: true, motivoAnulacion: 'Motivo', fechaAnulacion: new \DateTimeImmutable);
    }

    public function test_anulada_sin_fecha_anulacion_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(anulada: true, motivoAnulacion: 'Motivo', usuarioAnulacionId: 'u-2');
    }

    public function test_no_anulada_con_motivo_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(anulada: false, motivoAnulacion: 'Motivo');
    }

    public function test_con_anulacion_produce_una_venta_anulada_valida(): void
    {
        $venta = $this->venta();

        $anulada = $venta->conAnulacion('Devolución del cliente', 'usuario-2', new \DateTimeImmutable('2026-09-22'));

        $this->assertTrue($anulada->anulada);
        $this->assertSame('Devolución del cliente', $anulada->motivoAnulacion);
        $this->assertSame('usuario-2', $anulada->usuarioAnulacionId);
        $this->assertSame($venta->lineas, $anulada->lineas);
    }

    public function test_con_anulacion_y_motivo_vacio_lanza_excepcion(): void
    {
        $venta = $this->venta();

        $this->expectException(\InvalidArgumentException::class);

        $venta->conAnulacion('  ', 'usuario-2', new \DateTimeImmutable);
    }

    public function test_tipo_comprobante_factura_con_cliente_sin_ruc_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(tipoComprobante: TipoComprobante::FACTURA, serie: 'F001');
    }

    public function test_tipo_comprobante_boleta_con_cliente_ruc_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(
            tipoDocumentoCliente: TipoDocumentoCliente::RUC,
            numeroDocumentoCliente: '12345678901',
            nombreCliente: 'Distribuidora SAC',
            tipoComprobante: TipoComprobante::BOLETA,
            serie: 'B001',
        );
    }

    public function test_serie_que_no_corresponde_al_tipo_de_comprobante_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(tipoComprobante: TipoComprobante::BOLETA, serie: 'F001');
    }

    public function test_correlativo_no_positivo_lanza_excepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->venta(correlativo: 0);
    }

    public function test_boleta_con_serie_correcta_es_valida(): void
    {
        $venta = $this->venta(correlativo: 5);

        $this->assertSame(TipoComprobante::BOLETA, $venta->tipoComprobante);
        $this->assertSame('B001', $venta->serie);
        $this->assertSame(5, $venta->correlativo);
    }
}
