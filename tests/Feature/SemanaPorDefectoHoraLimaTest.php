<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Liquidaciones\Index as LiquidacionesIndex;
use App\Livewire\Pagos\Index as PagosIndex;
use App\Livewire\Reportes\Index as ReportesIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Congela el reloj en miércoles 20:00 hora Lima (ya jueves de madrugada en UTC) para probar que
 * la semana de liquidación por defecto de estas 3 pantallas no se adelanta un día por calcular
 * "ahora" en UTC en vez de America/Lima (ver App\Domain\Services\CicloSemanal).
 */
class SemanaPorDefectoHoraLimaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_liquidaciones_no_adelanta_la_semana_un_miercoles_por_la_noche(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-23 20:00:00', 'America/Lima'));

        Livewire::actingAs($this->admin())
            ->test(LiquidacionesIndex::class)
            ->assertSet('semanaInicio', '2026-09-17');
    }

    public function test_pagos_no_adelanta_la_semana_un_miercoles_por_la_noche(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-23 20:00:00', 'America/Lima'));

        Livewire::actingAs($this->admin())
            ->test(PagosIndex::class)
            ->assertSet('semanaInicio', '2026-09-17');
    }

    public function test_reportes_no_adelanta_la_semana_un_miercoles_por_la_noche(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-23 20:00:00', 'America/Lima'));

        Livewire::actingAs($this->admin())
            ->test(ReportesIndex::class)
            ->assertSet('semanaInicio', '2026-09-17');
    }
}
