<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Auth\CambiarContrasena;
use App\Application\Auth\IniciarSesion;
use App\Domain\Exceptions\CambioContrasenaInvalidoException;
use App\Domain\ResultadoLogin\CredencialesInvalidas;
use App\Domain\ResultadoLogin\CuentaBloqueada;
use App\Domain\ResultadoLogin\Exitoso;
use App\Domain\Usuario as UsuarioDominio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IniciarSesionApiRequest;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\Usuario as UsuarioEloquent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * Autenticación para la app móvil (docs/api-contrato.md). Reutiliza el caso de uso
 * App\Application\Auth\IniciarSesion tal cual lo usa Livewire\Auth\Login (bloqueo por intentos
 * incluido, RF-01) — este controlador solo traduce su resultado a HTTP + emite el token Sanctum.
 * Sin restricción por rol: los 5 roles de RolUsuario pueden autenticarse (confirmado con el
 * repo de la app móvil, que ya tiene pantalla propia para cada uno).
 */
final class AuthController extends Controller
{
    public function __construct(
        private readonly IniciarSesion $iniciarSesion,
    ) {}

    public function login(IniciarSesionApiRequest $request): JsonResponse
    {
        $datos = $request->validated();

        $resultado = $this->iniciarSesion->ejecutar(
            $datos['usuario'],
            $datos['contrasena'],
            now()->toImmutable(),
        );

        return match (true) {
            $resultado instanceof Exitoso => $this->respuestaExitosa($resultado->usuario, $datos['dispositivo']),
            $resultado instanceof CuentaBloqueada => response()->json([
                'message' => "Cuenta bloqueada por intentos fallidos. Intenta de nuevo en {$resultado->minutosRestantes} minuto(s).",
                'minutos_restantes' => $resultado->minutosRestantes,
            ], 423),
            $resultado instanceof CredencialesInvalidas => response()->json([
                'message' => 'Usuario o contraseña incorrectos.',
            ], Response::HTTP_UNAUTHORIZED),
            default => throw new \LogicException('ResultadoLogin no manejado: '.$resultado::class),
        };
    }

    /**
     * Revoca únicamente el token con el que se autenticó esta petición (no todos los
     * dispositivos del usuario).
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    /**
     * El usuario cambia su propia contraseña. Se cierran sus otras sesiones de la app (los demás
     * tokens): quien tenga la contraseña vieja en otro celular tiene que volver a entrar.
     */
    public function cambiarContrasena(Request $request, CambiarContrasena $cambiar): JsonResponse
    {
        $datos = $request->validate([
            'actual' => ['required', 'string'],
            'nueva' => ['required', 'string', 'max:100'],
        ]);
        $usuario = $request->user();

        try {
            $cambiar->ejecutar($usuario->id, $datos['actual'], $datos['nueva']);
        } catch (CambioContrasenaInvalidoException $e) {
            throw ValidationException::withMessages([$e->campo => $e->getMessage()]);
        }

        $usuario->tokens()->where('id', '!=', $usuario->currentAccessToken()->id)->delete();

        return response()->json(['cambiada' => true]);
    }

    private function respuestaExitosa(UsuarioDominio $usuario, string $dispositivo): JsonResponse
    {
        $modelo = UsuarioEloquent::findOrFail($usuario->id);

        $token = $modelo->createToken($dispositivo)->plainTextToken;

        // El modelo Kotlin actual (SesionActiva.centroAcopioId) todavía no se actualizó al
        // esquema nuevo del backend (ficha `acopiadores` separada): se resuelve aquí para no
        // dejar el contrato roto de entrada (ver docs/api-contrato.md).
        $centroAcopioId = $usuario->acopiadorId !== null
            ? Acopiador::find($usuario->acopiadorId)?->centro_acopio_id
            : null;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'usuario' => [
                'id' => $usuario->id,
                'nombre_usuario' => $usuario->nombreUsuario,
                'nombre_completo' => $usuario->nombreCompleto,
                'rol' => $usuario->rol->value,
                'acopiador_id' => $usuario->acopiadorId,
                'centro_acopio_id' => $centroAcopioId,
                'proveedor_id' => $usuario->proveedorId,
            ],
        ], Response::HTTP_OK);
    }
}
