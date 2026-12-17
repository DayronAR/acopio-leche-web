<?php

declare(strict_types=1);

namespace Tests\Feature\Rutas;

use App\Application\Rutas\CerrarRuta;
use App\Application\Rutas\GuardarRutaAcopio;
use App\Domain\Enums\EstadoParada;
use App\Domain\Enums\RolUsuario;
use App\Domain\Exceptions\AcopiadorNoSePuedeCambiarEnRutaIniciadaException;
use App\Domain\Exceptions\ProveedorYaEnOtraRutaVigenteException;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\ParadaRuta;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Rutas\Index as RutasIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regla confirmada por el usuario: un proveedor va en una sola ruta por día, aunque la otra ruta
 * de ese día ya esté cerrada — si no, el segundo acopiador lo veía como "ya entregado" sin
 * haberlo recogido. Y una ruta con paradas ya recogidas no cambia de acopiador.
 */
class UnaRutaPorDiaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]));
    }

    private function guardar(?string $id, string $acopiadorId, string $centroId, string $fecha, array $proveedorIds)
    {
        return app(GuardarRutaAcopio::class)->ejecutar(
            id: $id,
            nombre: 'Ruta '.$fecha,
            acopiadorId: $acopiadorId,
            centroSectorId: $centroId,
            fecha: new \DateTimeImmutable($fecha),
            paradasEnOrden: array_map(fn ($p) => ['proveedorId' => $p, 'ubicacionProveedorId' => null], $proveedorIds),
        );
    }

    public function test_proveedor_de_una_ruta_cerrada_no_entra_en_otra_ruta_del_mismo_dia(): void
    {
        $proveedor = Proveedor::factory()->create();
        $centro = CentroAcopio::factory()->create();
        $ruta = $this->guardar(null, Acopiador::factory()->create()->id, $centro->id, '2026-10-26', [$proveedor->id]);
        app(CerrarRuta::class)->ejecutar(rutaId: $ruta->id, volumenDescargadoLitros: 50.0, fechaHoraCierre: new \DateTimeImmutable('2026-10-26 12:00'));

        $this->expectException(ProveedorYaEnOtraRutaVigenteException::class);
        $this->guardar(null, Acopiador::factory()->create()->id, $centro->id, '2026-10-26', [$proveedor->id]);
    }

    public function test_proveedor_de_una_ruta_cerrada_si_entra_en_una_ruta_de_otro_dia(): void
    {
        $proveedor = Proveedor::factory()->create();
        $centro = CentroAcopio::factory()->create();
        $ruta = $this->guardar(null, Acopiador::factory()->create()->id, $centro->id, '2026-10-26', [$proveedor->id]);
        app(CerrarRuta::class)->ejecutar(rutaId: $ruta->id, volumenDescargadoLitros: 50.0, fechaHoraCierre: new \DateTimeImmutable('2026-10-26 12:00'));

        $nueva = $this->guardar(null, Acopiador::factory()->create()->id, $centro->id, '2026-10-27', [$proveedor->id]);

        $this->assertCount(1, $nueva->paradas);
    }

    public function test_selector_web_marca_ocupado_al_proveedor_de_una_ruta_cerrada_del_mismo_dia(): void
    {
        $proveedor = Proveedor::factory()->create(['nombre' => 'Rosa Quispe']);
        $centro = CentroAcopio::factory()->create();
        $ruta = $this->guardar(null, Acopiador::factory()->create()->id, $centro->id, now()->format('Y-m-d'), [$proveedor->id]);
        app(CerrarRuta::class)->ejecutar(rutaId: $ruta->id, volumenDescargadoLitros: 50.0, fechaHoraCierre: new \DateTimeImmutable);

        Livewire::test(RutasIndex::class)
            ->call('nuevo')
            ->assertSet('ocupados', fn (array $o) => isset($o[$proveedor->id]));
    }

    public function test_no_se_cambia_el_acopiador_de_una_ruta_con_paradas_recogidas(): void
    {
        $proveedores = Proveedor::factory()->count(2)->create();
        $centro = CentroAcopio::factory()->create();
        $acopiadorA = Acopiador::factory()->create();
        $ruta = $this->guardar(null, $acopiadorA->id, $centro->id, '2026-10-26', $proveedores->pluck('id')->all());
        ParadaRuta::where('proveedor_id', $proveedores[0]->id)->update(['estado_parada' => EstadoParada::VISITADO->value]);

        $this->expectException(AcopiadorNoSePuedeCambiarEnRutaIniciadaException::class);
        $this->guardar($ruta->id, Acopiador::factory()->create()->id, $centro->id, '2026-10-26', $proveedores->pluck('id')->all());
    }

    public function test_editar_una_ruta_iniciada_sin_cambiar_acopiador_conserva_lo_visitado(): void
    {
        $proveedores = Proveedor::factory()->count(2)->create();
        $centro = CentroAcopio::factory()->create();
        $acopiador = Acopiador::factory()->create();
        $ruta = $this->guardar(null, $acopiador->id, $centro->id, '2026-10-26', [$proveedores[0]->id]);
        ParadaRuta::where('proveedor_id', $proveedores[0]->id)->update(['estado_parada' => EstadoParada::VISITADO->value]);

        $this->guardar($ruta->id, $acopiador->id, $centro->id, '2026-10-26', [$proveedores[0]->id, $proveedores[1]->id]);

        $this->assertSame(EstadoParada::VISITADO, ParadaRuta::where('proveedor_id', $proveedores[0]->id)->sole()->estado_parada);
        $this->assertSame(EstadoParada::PENDIENTE, ParadaRuta::where('proveedor_id', $proveedores[1]->id)->sole()->estado_parada);
    }
}
