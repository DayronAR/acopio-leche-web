<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Services\CicloSemanal;
use PHPUnit\Framework\TestCase;

/**
 * La semana de liquidación va de jueves a miércoles (RN confirmada). El caso que motiva estos
 * tests: una entrega o venta hecha un miércoles a las 20:00 hora Lima ya es, en UTC, la
 * madrugada del jueves siguiente — si `inicioDeSemana` recibiera esa hora en UTC en vez de en
 * America/Lima, calcularía la semana equivocada (adelantada un día).
 */
class CicloSemanalTest extends TestCase
{
    public function test_miercoles_20_00_hora_lima_pertenece_a_la_semana_que_empezo_el_jueves_anterior(): void
    {
        $miercolesNoche = new \DateTimeImmutable('2026-09-23 20:00:00', new \DateTimeZone('America/Lima'));

        $inicio = CicloSemanal::inicioDeSemana($miercolesNoche);

        $this->assertSame('2026-09-17', $inicio->format('Y-m-d'));
    }

    public function test_miercoles_20_00_hora_lima_ya_es_jueves_en_utc_pero_la_semana_no_debe_adelantarse(): void
    {
        // Mismo instante que el caso anterior, expresado tal como quedaría si el servidor
        // calculara "ahora" en UTC en vez de America/Lima: 2026-09-24 01:00 UTC.
        $mismoInstanteEnUtc = new \DateTimeImmutable('2026-09-24 01:00:00', new \DateTimeZone('UTC'));

        $inicioSiUsaraUtc = CicloSemanal::inicioDeSemana($mismoInstanteEnUtc);

        // Con la fecha en UTC ya se lee como jueves, así que el cálculo se adelanta una semana:
        // esto es exactamente el bug que se evita pasando la hora en America/Lima.
        $this->assertSame('2026-09-24', $inicioSiUsaraUtc->format('Y-m-d'));
        $this->assertNotSame('2026-09-17', $inicioSiUsaraUtc->format('Y-m-d'));
    }

    public function test_miercoles_23_59_59_hora_lima_sigue_en_la_semana_que_esta_por_cerrar(): void
    {
        $finDelMiercoles = new \DateTimeImmutable('2026-09-23 23:59:59', new \DateTimeZone('America/Lima'));

        $inicio = CicloSemanal::inicioDeSemana($finDelMiercoles);

        $this->assertSame('2026-09-17', $inicio->format('Y-m-d'));
    }

    public function test_jueves_00_00_00_hora_lima_ya_pertenece_a_la_semana_que_recien_empieza(): void
    {
        $inicioDelJueves = new \DateTimeImmutable('2026-09-24 00:00:00', new \DateTimeZone('America/Lima'));

        $inicio = CicloSemanal::inicioDeSemana($inicioDelJueves);

        $this->assertSame('2026-09-24', $inicio->format('Y-m-d'));
    }

    public function test_jueves_00_30_hora_lima_pertenece_a_la_semana_que_recien_empezo(): void
    {
        $madrugadaDelJueves = new \DateTimeImmutable('2026-09-24 00:30:00', new \DateTimeZone('America/Lima'));

        $inicio = CicloSemanal::inicioDeSemana($madrugadaDelJueves);

        $this->assertSame('2026-09-24', $inicio->format('Y-m-d'));
    }

    public function test_fecha_de_pago_es_el_viernes_siguiente_al_cierre_de_la_semana(): void
    {
        $semanaInicio = new \DateTimeImmutable('2026-09-24 00:00:00', new \DateTimeZone('America/Lima'));

        $fechaPago = CicloSemanal::fechaDePago($semanaInicio);

        $this->assertSame('2026-10-02', $fechaPago->format('Y-m-d'));
    }
}
