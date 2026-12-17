<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Cuenta\CambiarContrasena;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CambiarContrasenaTest extends TestCase
{
    use RefreshDatabase;

    private function iniciarEnLaApp(string $usuario, string $contrasena, string $dispositivo = 'celular-1'): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'usuario' => $usuario, 'contrasena' => $contrasena, 'dispositivo' => $dispositivo,
        ])->assertOk()->json('token');
    }

    public function test_desde_la_app_cambia_la_contrasena_y_cierra_los_otros_celulares(): void
    {
        Usuario::factory()->create(['nombre_usuario' => 'rosa', 'password' => 'temporal1']);
        $tokenOtro = $this->iniciarEnLaApp('rosa', 'temporal1', 'celular-viejo');
        $token = $this->iniciarEnLaApp('rosa', 'temporal1');

        $this->withToken($token)->putJson('/api/v1/auth/contrasena', ['actual' => 'temporal1', 'nueva' => 'Leche2026nueva'])
            ->assertOk()
            ->assertJsonPath('cambiada', true);

        $this->assertTrue(Hash::check('Leche2026nueva', Usuario::where('nombre_usuario', 'rosa')->value('password')));
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenOtro)->postJson('/api/v1/auth/logout')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->putJson('/api/v1/auth/contrasena', ['actual' => 'Leche2026nueva', 'nueva' => 'OtraClave99'])->assertOk();
    }

    public function test_rechaza_la_actual_incorrecta_y_una_nueva_debil(): void
    {
        Usuario::factory()->create(['nombre_usuario' => 'rosa', 'password' => 'temporal1']);
        $token = $this->iniciarEnLaApp('rosa', 'temporal1');

        $this->withToken($token)->putJson('/api/v1/auth/contrasena', ['actual' => 'otra', 'nueva' => 'Leche2026nueva'])
            ->assertUnprocessable()->assertJsonValidationErrors(['actual']);
        $this->withToken($token)->putJson('/api/v1/auth/contrasena', ['actual' => 'temporal1', 'nueva' => 'corta1'])
            ->assertUnprocessable()->assertJsonValidationErrors(['nueva']);
        $this->withToken($token)->putJson('/api/v1/auth/contrasena', ['actual' => 'temporal1', 'nueva' => 'solamenteletras'])
            ->assertUnprocessable()->assertJsonValidationErrors(['nueva']);
        $this->assertTrue(Hash::check('temporal1', Usuario::where('nombre_usuario', 'rosa')->value('password')));
    }

    public function test_desde_la_web_cambia_la_contrasena_y_revoca_los_tokens_de_la_app(): void
    {
        $usuario = Usuario::factory()->create(['nombre_usuario' => 'admin2', 'password' => 'temporal1']);
        $usuario->createToken('celular');

        $this->actingAs($usuario)->get(route('cuenta.contrasena'))->assertOk()->assertSee('Contraseña actual');

        Livewire::actingAs($usuario)
            ->test(CambiarContrasena::class)
            ->set('actual', 'temporal1')
            ->set('nueva', 'Leche2026nueva')
            ->set('confirmacion', 'Leche2026nueva')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('cambiada', true);

        $this->assertTrue(Hash::check('Leche2026nueva', $usuario->fresh()->password));
        $this->assertSame(0, $usuario->tokens()->count());
    }

    public function test_desde_la_web_la_confirmacion_debe_coincidir(): void
    {
        $usuario = Usuario::factory()->create(['password' => 'temporal1']);

        Livewire::actingAs($usuario)
            ->test(CambiarContrasena::class)
            ->set('actual', 'temporal1')
            ->set('nueva', 'Leche2026nueva')
            ->set('confirmacion', 'Leche2026otra')
            ->call('guardar')
            ->assertHasErrors(['confirmacion']);
    }
}
