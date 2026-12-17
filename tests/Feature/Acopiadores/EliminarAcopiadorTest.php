<?php

declare(strict_types=1);

namespace Tests\Feature\Acopiadores;

use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Acopiadores\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Tests\TestCase;

class EliminarAcopiadorTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
    }

    private function acopiadorConCuenta(): Acopiador
    {
        $acopiador = Acopiador::factory()->create(['centro_acopio_id' => CentroAcopio::factory()->create()->id]);
        Usuario::factory()->acopiador($acopiador)->create()->createToken('app');

        return $acopiador;
    }

    private function darleUnaRuta(Acopiador $acopiador): void
    {
        RutaAcopio::create([
            'id' => (string) Str::uuid(),
            'nombre' => 'Ruta de prueba',
            'acopiador_id' => $acopiador->id,
            'centro_sector_id' => $acopiador->centro_acopio_id,
            'fecha' => now()->format('Y-m-d'),
            'estado' => 'EN_CURSO',
        ]);
    }

    public function test_la_web_elimina_al_acopiador_sin_historial_junto_con_su_cuenta_y_sesiones(): void
    {
        $acopiador = $this->acopiadorConCuenta();

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->assertSee('Eliminar')
            ->call('eliminar', $acopiador->id)
            ->assertSee('Acopiador eliminado');

        $this->assertModelMissing($acopiador);
        $this->assertDatabaseMissing('users', ['acopiador_id' => $acopiador->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_la_web_no_elimina_al_acopiador_con_rutas_y_explica_por_que(): void
    {
        $acopiador = $this->acopiadorConCuenta();
        $this->darleUnaRuta($acopiador);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('eliminar', $acopiador->id)
            ->assertSee('No se puede eliminar')
            ->assertSee('1 ruta(s)');

        $this->assertModelExists($acopiador);
        $this->assertDatabaseHas('users', ['acopiador_id' => $acopiador->id]);
    }

    public function test_la_api_elimina_sin_historial_y_responde_422_con_historial(): void
    {
        Sanctum::actingAs($this->admin());
        $libre = $this->acopiadorConCuenta();
        $conRuta = $this->acopiadorConCuenta();
        $this->darleUnaRuta($conRuta);

        $this->deleteJson("/api/v1/admin/acopiadores/{$libre->id}")
            ->assertOk()->assertJsonPath('eliminado', true);
        $this->assertModelMissing($libre);

        $this->deleteJson("/api/v1/admin/acopiadores/{$conRuta->id}")
            ->assertUnprocessable()->assertJsonValidationErrors(['acopiador']);
        $this->assertModelExists($conRuta);

        // Repetir el borrado de uno que ya no existe no falla.
        $this->deleteJson("/api/v1/admin/acopiadores/{$libre->id}")->assertOk();
    }

    public function test_solo_el_administrador_puede_eliminar_por_la_api(): void
    {
        $acopiador = $this->acopiadorConCuenta();
        Sanctum::actingAs(Usuario::factory()->acopiador($acopiador)->create());

        $this->deleteJson("/api/v1/admin/acopiadores/{$acopiador->id}")->assertForbidden();
        $this->assertModelExists($acopiador);
    }
}
