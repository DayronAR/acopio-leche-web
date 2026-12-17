<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AcopiadoresAppApiTest extends TestCase
{
    use RefreshDatabase;

    private function cuerpo(string $centroId, array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Julio Mamani',
            'centro_acopio_id' => $centroId,
            'vehiculo' => 'Motocarga',
            'sectores_asignados' => ['Sector Norte'],
        ], $cambios);
    }

    public function test_crea_el_acopiador_con_su_cuenta_y_devuelve_la_contrasena_temporal(): void
    {
        $centro = CentroAcopio::factory()->create();
        Sanctum::actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]));
        $id = (string) Str::uuid();

        $respuesta = $this->putJson("/api/v1/admin/acopiadores/{$id}", $this->cuerpo($centro->id, ['nombre_usuario' => 'jmamani']))
            ->assertOk()
            ->assertJsonPath('acopiador.nombre', 'Julio Mamani')
            ->assertJsonPath('cuenta.usuario', 'jmamani');

        $usuario = Usuario::where('nombre_usuario', 'jmamani')->firstOrFail();
        $this->assertSame($id, $usuario->acopiador_id);
        $this->assertSame(RolUsuario::ACOPIADOR, $usuario->rol);
        $this->assertTrue(Hash::check($respuesta->json('cuenta.contrasena_temporal'), $usuario->password));
    }

    public function test_editar_no_crea_otra_cuenta_y_un_usuario_repetido_responde_422(): void
    {
        $centro = CentroAcopio::factory()->create();
        Sanctum::actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR, 'nombre_usuario' => 'ocupado']));
        $acopiador = Acopiador::factory()->create();

        $this->putJson("/api/v1/admin/acopiadores/{$acopiador->id}", $this->cuerpo($centro->id, ['nombre' => 'Nuevo nombre', 'nombre_usuario' => 'otro']))
            ->assertOk()
            ->assertJsonPath('cuenta', null);
        $this->assertSame('Nuevo nombre', $acopiador->fresh()->nombre);

        $this->putJson('/api/v1/admin/acopiadores/'.Str::uuid(), $this->cuerpo($centro->id, ['nombre_usuario' => 'ocupado']))
            ->assertUnprocessable()->assertJsonValidationErrors(['nombre_usuario']);
        $this->assertSame(1, Acopiador::count());
    }

    public function test_solo_el_administrador(): void
    {
        Sanctum::actingAs(Usuario::factory()->create(['rol' => RolUsuario::ENCARGADO_PAGOS]));

        $this->putJson('/api/v1/admin/acopiadores/'.Str::uuid(), [])->assertForbidden();
    }
}
