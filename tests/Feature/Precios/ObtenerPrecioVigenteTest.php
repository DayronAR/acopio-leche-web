<?php

declare(strict_types=1);

namespace Tests\Feature\Precios;

use App\Application\Precios\ObtenerPrecioVigente;
use App\Domain\Exceptions\PrecioNoVigenteException;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El pago de una entrega usa el precio vigente en la fecha exacta de esa entrega (ver
 * App\Application\Precios\ObtenerPrecioVigente). Cubre el día exacto del cambio de temporada:
 * fecha_inicio/fecha_fin son columnas `date` sin hora, así que la comparación es por
 * calendario, no por instante — no debería depender del huso horario del servidor.
 */
class ObtenerPrecioVigenteTest extends TestCase
{
    use RefreshDatabase;

    private function sembrarDosTemporadas(): void
    {
        PrecioTemporada::factory()->create([
            'nombre_temporada' => 'Temporada A',
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2026-06-30',
            'precio_por_litro' => 1.70,
        ]);

        PrecioTemporada::factory()->create([
            'nombre_temporada' => 'Temporada B',
            'fecha_inicio' => '2026-07-01',
            'fecha_fin' => '2026-12-31',
            'precio_por_litro' => 1.85,
        ]);
    }

    public function test_el_ultimo_dia_de_una_temporada_usa_el_precio_de_esa_temporada(): void
    {
        $this->sembrarDosTemporadas();

        $precio = app(ObtenerPrecioVigente::class)->ejecutar(new \DateTimeImmutable('2026-06-30'));

        $this->assertSame('Temporada A', $precio->nombreTemporada);
        $this->assertSame(1.70, $precio->precioPorLitro);
    }

    public function test_el_primer_dia_de_la_siguiente_temporada_ya_usa_el_precio_nuevo(): void
    {
        $this->sembrarDosTemporadas();

        $precio = app(ObtenerPrecioVigente::class)->ejecutar(new \DateTimeImmutable('2026-07-01'));

        $this->assertSame('Temporada B', $precio->nombreTemporada);
        $this->assertSame(1.85, $precio->precioPorLitro);
    }

    public function test_una_fecha_sin_ninguna_temporada_vigente_falla_de_forma_visible(): void
    {
        $this->sembrarDosTemporadas();

        $this->expectException(PrecioNoVigenteException::class);

        app(ObtenerPrecioVigente::class)->ejecutar(new \DateTimeImmutable('2027-01-15'));
    }
}
