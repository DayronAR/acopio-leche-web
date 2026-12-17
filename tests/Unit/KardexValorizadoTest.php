<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Kardex\KardexValorizado;
use App\Domain\Kardex\MovimientoKardex;
use PHPUnit\Framework\TestCase;

class KardexValorizadoTest extends TestCase
{
    private function m(string $fecha, bool $entra, float $cant, ?float $costo = null, ?string $registra = null, ?string $usa = null): MovimientoKardex
    {
        return new MovimientoKardex(new \DateTimeImmutable($fecha), $entra ? 'Entrada' : 'Salida', null, $entra, $cant, $costo, $registra, $usa);
    }

    public function test_promedio_ponderado_entre_dos_compras_y_una_salida(): void
    {
        $k = new KardexValorizado([
            $this->m('2026-10-01', true, 10, 2.0),
            $this->m('2026-10-02', true, 10, 4.0),
            $this->m('2026-10-03', false, 5),
        ], null, null, 0.0);

        $this->assertSame(3.0, $k->lineas[2]->salidaCostoUnitario);
        $this->assertSame(15.0, $k->lineas[2]->salidaTotal);
        $this->assertSame(15.0, $k->saldoFinalCantidad);
        $this->assertSame(45.0, $k->saldoFinalTotal);
    }

    public function test_el_rango_parte_del_saldo_real_anterior(): void
    {
        $k = new KardexValorizado([
            $this->m('2026-09-01', true, 10, 2.0),
            $this->m('2026-10-05', false, 4),
        ], new \DateTimeImmutable('2026-10-01'), new \DateTimeImmutable('2026-10-31 23:59:59'), 0.0);

        $this->assertSame(10.0, $k->saldoInicialCantidad);
        $this->assertSame(20.0, $k->saldoInicialTotal);
        $this->assertCount(1, $k->lineas);
        $this->assertSame(12.0, $k->saldoFinalTotal);
    }

    public function test_anular_una_venta_devuelve_al_costo_con_que_salio(): void
    {
        $k = new KardexValorizado([
            $this->m('2026-10-01', true, 10, 2.0),
            $this->m('2026-10-02', false, 5, registra: 'venta:1'),
            $this->m('2026-10-03', true, 5, 8.0),
            $this->m('2026-10-04', true, 5, usa: 'venta:1'),
        ], null, null, 0.0);

        $this->assertSame(2.0, $k->lineas[3]->entradaCostoUnitario);
        $this->assertSame(15.0, $k->saldoFinalCantidad);
        $this->assertSame(60.0, $k->saldoFinalTotal);
    }

    public function test_sin_saldo_ni_costo_usa_el_costo_de_referencia(): void
    {
        $k = new KardexValorizado([$this->m('2026-10-01', true, 3)], null, null, 1.5);

        $this->assertSame(1.5, $k->lineas[0]->entradaCostoUnitario);
        $this->assertSame(4.5, $k->saldoFinalTotal);
    }

    public function test_al_quedar_en_cero_no_queda_valor_residual(): void
    {
        $k = new KardexValorizado([
            $this->m('2026-10-01', true, 3, 1.0),
            $this->m('2026-10-02', true, 3, 2.0),
            $this->m('2026-10-03', false, 6),
        ], null, null, 0.0);

        $this->assertSame(0.0, $k->saldoFinalCantidad);
        $this->assertSame(0.0, $k->saldoFinalTotal);
        $this->assertSame(9.0, $k->lineas[2]->salidaTotal);
    }
}
