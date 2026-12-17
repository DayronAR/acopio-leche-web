<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\Liquidacion;
use App\Infrastructure\Persistence\Eloquent\ParadaRuta;
use App\Infrastructure\Persistence\Eloquent\PrecioTemporada;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Fase 11: el administrador guarda/borra rutas y genera liquidaciones desde la app, en línea, con
 * los mismos casos de uso y reglas que la web.
 */
class AdminEnLineaApiTest extends TestCase
{
    use RefreshDatabase;

    private CentroAcopio $centro;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(Usuario::factory()->create());
        $this->centro = CentroAcopio::factory()->create();
    }

    private function acopiador(): Acopiador
    {
        return Acopiador::factory()->create(['centro_acopio_id' => $this->centro->id]);
    }

    /** @param list<Proveedor> $proveedores */
    private function cuerpoRuta(Acopiador $acopiador, array $proveedores): array
    {
        return [
            'nombre' => 'Ruta Norte',
            'acopiador_id' => $acopiador->id,
            'centro_sector_id' => $this->centro->id,
            'fecha' => now()->format('Y-m-d'),
            'paradas' => array_map(fn (Proveedor $p) => ['proveedor_id' => $p->id], $proveedores),
        ];
    }

    public function test_crea_y_edita_una_ruta_desde_la_app(): void
    {
        $acopiador = $this->acopiador();
        [$p1, $p2] = Proveedor::factory()->count(2)->create()->all();
        $id = (string) Str::uuid();

        $this->putJson("/api/v1/admin/rutas/{$id}", $this->cuerpoRuta($acopiador, [$p1]))->assertOk();
        $this->assertSame(1, ParadaRuta::where('ruta_acopio_id', $id)->count());

        $this->putJson("/api/v1/admin/rutas/{$id}", $this->cuerpoRuta($acopiador, [$p2, $p1]))->assertOk();
        $this->assertSame([$p2->id, $p1->id], ParadaRuta::where('ruta_acopio_id', $id)->orderBy('orden')->pluck('proveedor_id')->all());
    }

    public function test_un_proveedor_en_otra_ruta_vigente_responde_422(): void
    {
        $proveedor = Proveedor::factory()->create();
        $this->putJson('/api/v1/admin/rutas/'.Str::uuid(), $this->cuerpoRuta($this->acopiador(), [$proveedor]))->assertOk();

        $this->putJson('/api/v1/admin/rutas/'.Str::uuid(), $this->cuerpoRuta($this->acopiador(), [$proveedor]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ruta');
    }

    public function test_borra_una_ruta_sin_avance_pero_no_una_con_avance(): void
    {
        $proveedor = Proveedor::factory()->create();
        $id = (string) Str::uuid();
        $this->putJson("/api/v1/admin/rutas/{$id}", $this->cuerpoRuta($this->acopiador(), [$proveedor]))->assertOk();

        ParadaRuta::where('ruta_acopio_id', $id)->update(['estado_parada' => 'VISITADA']);
        $this->deleteJson("/api/v1/admin/rutas/{$id}")->assertUnprocessable()->assertJsonValidationErrors('ruta');
        $this->putJson("/api/v1/admin/rutas/{$id}", $this->cuerpoRuta($this->acopiador(), [$proveedor]))->assertUnprocessable();

        ParadaRuta::where('ruta_acopio_id', $id)->update(['estado_parada' => 'PENDIENTE']);
        $this->deleteJson("/api/v1/admin/rutas/{$id}")->assertOk()->assertJsonPath('eliminada', true);
        $this->assertNull(RutaAcopio::find($id));

        // Reintentar el borrado (se perdió la respuesta) no falla.
        $this->deleteJson("/api/v1/admin/rutas/{$id}")->assertOk();
    }

    public function test_genera_las_liquidaciones_de_la_semana_y_las_devuelve(): void
    {
        PrecioTemporada::factory()->create(['precio_por_litro' => 2.00]);
        $proveedor = Proveedor::factory()->create();
        $entrega = new Entrega;
        $entrega->forceFill([
            'id' => (string) Str::uuid(),
            'proveedor_id' => $proveedor->id,
            'centro_acopio_id' => $this->centro->id,
            'fecha' => now()->format('Y-m-d'),
            'turno' => 'MANANA',
            'volumen_litros' => 25,
            'cantidad_porongos' => 1,
            'estado_tipo' => 'Aceptada',
        ])->save();

        // Cualquier día de la semana sirve: se corrige al jueves.
        $this->postJson('/api/v1/admin/liquidaciones/generar', ['semana_inicio' => now()->format('Y-m-d')])
            ->assertOk()
            ->assertJsonPath('semana_inicio', Carbon::now()->startOfWeek(Carbon::THURSDAY)->format('Y-m-d'))
            ->assertJsonPath('generadas', 1)
            ->assertJsonPath('liquidaciones.0.proveedor_id', $proveedor->id)
            ->assertJsonPath('liquidaciones.0.monto_bruto', '50.00');

        $this->assertSame(1, Liquidacion::count());
    }

    public function test_la_bajada_del_admin_trae_liquidaciones_y_los_ids_de_rutas(): void
    {
        $proveedor = Proveedor::factory()->create();
        $id = (string) Str::uuid();
        $this->putJson("/api/v1/admin/rutas/{$id}", $this->cuerpoRuta($this->acopiador(), [$proveedor]))->assertOk();

        $this->getJson('/api/v1/sync/bajada/administrador')
            ->assertOk()
            ->assertJsonPath('rutas_ids', [$id])
            ->assertJsonStructure(['liquidaciones', 'rutas_ids_desde_fecha']);
    }

    public function test_otro_rol_no_puede(): void
    {
        Sanctum::actingAs(Usuario::factory()->acopiador($this->acopiador())->create());

        $this->deleteJson('/api/v1/admin/rutas/'.Str::uuid())->assertForbidden();
        $this->postJson('/api/v1/admin/liquidaciones/generar', [])->assertForbidden();
    }
}
