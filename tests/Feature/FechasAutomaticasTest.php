<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Compras\Index as ComprasIndex;
use App\Livewire\Reuniones\Index as ReunionesIndex;
use App\Livewire\Rutas\Index as RutasIndex;
use App\Support\Correlativos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Fechas de los hechos del día (siempre hoy) y planificación (hoy o después), y códigos automáticos. */
class FechasAutomaticasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]));
    }

    public function test_el_lote_y_la_compra_interna_siguen_el_correlativo_del_dia(): void
    {
        $hoy = now();
        $this->assertSame('L-'.$hoy->format('ymd').'-01', Correlativos::loteDeProduccion($hoy));
        DB::table('compras')->insert(['id' => (string) \Illuminate\Support\Str::uuid(), 'fecha' => $hoy, 'numero_comprobante' => 'C-'.$hoy->format('ymd').'-04', 'anulada' => false, 'usuario_id' => auth()->id(), 'created_at' => $hoy, 'updated_at' => $hoy]);
        $this->assertSame('C-'.$hoy->format('ymd').'-05', Correlativos::compraInterna($hoy));
    }

    public function test_una_compra_sin_comprobante_se_guarda_con_fecha_de_hoy_y_numero_interno(): void
    {
        $insumo = InsumoLacteo::factory()->create();

        Livewire::test(ComprasIndex::class)
            ->call('nuevo')
            ->set('fecha', '2020-01-01') // aunque alguien la manipule, se guarda hoy
            ->set('insumoParaAgregar', $insumo->id)
            ->set('cantidadParaAgregar', '5')
            ->set('costoUnitarioParaAgregar', '2')
            ->call('agregarLinea')
            ->call('guardar')
            ->assertHasNoErrors();

        $compra = DB::table('compras')->first();
        $this->assertSame(now()->format('Y-m-d'), substr((string) $compra->fecha, 0, 10));
        $this->assertSame('C-'.now()->format('ymd').'-01', $compra->numero_comprobante);
    }

    public function test_no_se_crea_una_ruta_ni_una_reunion_en_una_fecha_pasada(): void
    {
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();
        $proveedor = Proveedor::factory()->create();

        Livewire::test(RutasIndex::class)
            ->call('nuevo')
            ->set('nombre', 'Ruta')
            ->set('acopiadorId', $acopiador->id)
            ->set('centroSectorId', $centro->id)
            ->set('fecha', now()->subDay()->format('Y-m-d'))
            ->set('proveedorParaAgregar', $proveedor->id)
            ->call('agregarParada')
            ->call('guardar')
            ->assertHasErrors(['fecha']);

        Livewire::test(ReunionesIndex::class)
            ->call('nuevo')
            ->set('tipo', 'REUNION')
            ->set('tema', 'Tema')
            ->set('fecha', now()->subDay()->format('Y-m-d'))
            ->set('horaInicio', '09:00')
            ->set('horaFin', '10:00')
            ->set('lugar', 'Local')
            ->call('guardar')
            ->assertHasErrors(['fecha']);
    }
}
