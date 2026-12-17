<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Cubre el contrato exacto de docs/api-contrato.md para POST /api/v1/auth/login y
 * POST /api/v1/auth/logout: reutiliza IniciarSesion (bloqueo por intentos incluido) sin
 * restricción por rol, emite/revoca un token Sanctum real.
 */
class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_con_credenciales_correctas_devuelve_token_y_datos_del_usuario(): void
    {
        $acopiador = Acopiador::factory()->create();
        $usuario = Usuario::factory()->acopiador($acopiador)->create([
            'nombre_usuario' => 'jacopiador1',
            'password' => 'clave-secreta',
            'nombre_completo' => 'Juan Pérez Quispe',
        ]);

        $respuesta = $this->postJson('/api/v1/auth/login', [
            'usuario' => 'jacopiador1',
            'contrasena' => 'clave-secreta',
            'dispositivo' => 'Pixel 7 Pro - Android 14',
        ]);

        $respuesta->assertOk();
        $respuesta->assertJsonStructure(['token', 'token_type', 'usuario' => [
            'id', 'nombre_usuario', 'nombre_completo', 'rol', 'acopiador_id', 'centro_acopio_id', 'proveedor_id',
        ]]);
        $respuesta->assertJson([
            'token_type' => 'Bearer',
            'usuario' => [
                'id' => $usuario->id,
                'nombre_usuario' => 'jacopiador1',
                'nombre_completo' => 'Juan Pérez Quispe',
                'rol' => 'ACOPIADOR',
                'acopiador_id' => $acopiador->id,
                'centro_acopio_id' => $acopiador->centro_acopio_id,
                'proveedor_id' => null,
            ],
        ]);
        $this->assertNotEmpty($respuesta->json('token'));

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $usuario->id,
            'name' => 'Pixel 7 Pro - Android 14',
        ]);
    }

    public function test_login_con_contrasena_incorrecta_responde_401_sin_revelar_el_campo(): void
    {
        Usuario::factory()->create([
            'nombre_usuario' => 'admin1',
            'password' => 'clave-correcta',
        ]);

        $respuesta = $this->postJson('/api/v1/auth/login', [
            'usuario' => 'admin1',
            'contrasena' => 'clave-incorrecta',
            'dispositivo' => 'iPhone 15',
        ]);

        $respuesta->assertStatus(401);
        $respuesta->assertJson(['message' => 'Usuario o contraseña incorrectos.']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_con_usuario_inexistente_responde_401(): void
    {
        $respuesta = $this->postJson('/api/v1/auth/login', [
            'usuario' => 'no-existe',
            'contrasena' => 'cualquiera',
            'dispositivo' => 'iPhone 15',
        ]);

        $respuesta->assertStatus(401);
        $respuesta->assertJson(['message' => 'Usuario o contraseña incorrectos.']);
    }

    /** @return list<array{0: string}> */
    public static function rolesPermitidos(): array
    {
        return [
            [RolUsuario::ADMINISTRADOR->value],
            [RolUsuario::ENCARGADO_PAGOS->value],
            [RolUsuario::PRODUCTOR_LACTEOS->value],
        ];
    }

    #[DataProvider('rolesPermitidos')]
    public function test_login_no_restringe_por_rol(string $rol): void
    {
        Usuario::factory()->create([
            'nombre_usuario' => 'usuario-'.strtolower($rol),
            'password' => 'clave-secreta',
            'rol' => RolUsuario::from($rol),
        ]);

        $respuesta = $this->postJson('/api/v1/auth/login', [
            'usuario' => 'usuario-'.strtolower($rol),
            'contrasena' => 'clave-secreta',
            'dispositivo' => 'Dispositivo de prueba',
        ]);

        $respuesta->assertOk();
        $respuesta->assertJsonPath('usuario.rol', $rol);
    }

    public function test_login_bloquea_la_cuenta_tras_tres_intentos_fallidos_y_responde_423(): void
    {
        Usuario::factory()->create([
            'nombre_usuario' => 'jacopiador2',
            'password' => 'clave-secreta',
        ]);

        // La política bloquea a partir del 4to intento: los primeros 3 fallidos se registran
        // (evaluar() solo revisa el bloqueo ANTES de intentar la contraseña, así que el 3er
        // intento todavía alcanza a fallar por credenciales, no por bloqueo).
        for ($intento = 1; $intento <= 4; $intento++) {
            $respuesta = $this->postJson('/api/v1/auth/login', [
                'usuario' => 'jacopiador2',
                'contrasena' => 'clave-incorrecta',
                'dispositivo' => 'Dispositivo de prueba',
            ]);
        }

        $respuesta->assertStatus(423);
        $respuesta->assertJsonStructure(['message', 'minutos_restantes']);
        $respuesta->assertJson(['minutos_restantes' => 10]);

        // Incluso con la contraseña correcta, la cuenta sigue bloqueada.
        $respuestaConClaveCorrecta = $this->postJson('/api/v1/auth/login', [
            'usuario' => 'jacopiador2',
            'contrasena' => 'clave-secreta',
            'dispositivo' => 'Dispositivo de prueba',
        ]);
        $respuestaConClaveCorrecta->assertStatus(423);
    }

    public function test_login_sin_dispositivo_falla_la_validacion(): void
    {
        $respuesta = $this->postJson('/api/v1/auth/login', [
            'usuario' => 'jacopiador1',
            'contrasena' => 'clave-secreta',
        ]);

        $respuesta->assertStatus(422);
        $respuesta->assertJsonValidationErrors(['dispositivo']);
    }

    public function test_login_sin_usuario_ni_contrasena_falla_la_validacion(): void
    {
        $respuesta = $this->postJson('/api/v1/auth/login', [
            'dispositivo' => 'Dispositivo de prueba',
        ]);

        $respuesta->assertStatus(422);
        $respuesta->assertJsonValidationErrors(['usuario', 'contrasena']);
    }

    public function test_login_respeta_el_limite_de_intentos_por_ip(): void
    {
        for ($intento = 1; $intento <= 10; $intento++) {
            $respuesta = $this->postJson('/api/v1/auth/login', [
                'usuario' => 'usuario-inexistente-'.$intento,
                'contrasena' => 'cualquiera',
                'dispositivo' => 'Dispositivo de prueba',
            ]);
            $respuesta->assertStatus(401);
        }

        $respuestaExcedida = $this->postJson('/api/v1/auth/login', [
            'usuario' => 'usuario-inexistente-11',
            'contrasena' => 'cualquiera',
            'dispositivo' => 'Dispositivo de prueba',
        ]);

        $respuestaExcedida->assertStatus(429);
    }

    public function test_logout_sin_token_responde_401(): void
    {
        $this->postJson('/api/v1/auth/logout')->assertUnauthorized();
    }

    public function test_logout_revoca_el_token_actual(): void
    {
        $usuario = Usuario::factory()->create();
        $token = $usuario->createToken('Dispositivo de prueba');

        $respuesta = $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
            ->postJson('/api/v1/auth/logout');

        $respuesta->assertOk();
        $respuesta->assertJson(['message' => 'Sesión cerrada.']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /**
     * Deliberadamente UNA sola petición autenticada por test: el guard de Sanctum
     * (Illuminate\Auth\RequestGuard) cachea el usuario resuelto en la instancia del guard, no
     * por petición — dentro de un mismo método de test, una segunda llamada autenticada
     * reutilizaría ese caché en vez de volver a resolver contra la BD. Por eso el token se
     * revoca ANTES de la única llamada HTTP de este test, no después de una llamada previa.
     */
    public function test_un_token_ya_revocado_no_autentica(): void
    {
        $usuario = Usuario::factory()->create();
        $token = $usuario->createToken('Dispositivo de prueba');
        $token->accessToken->delete();

        $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
            ->postJson('/api/v1/auth/logout')
            ->assertUnauthorized();
    }

    public function test_logout_no_revoca_los_tokens_de_otros_dispositivos(): void
    {
        $usuario = Usuario::factory()->create();
        $tokenCelular = $usuario->createToken('Celular');
        $usuario->createToken('Tablet');

        $this->withHeader('Authorization', 'Bearer '.$tokenCelular->plainTextToken)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'Tablet']);
    }
}
