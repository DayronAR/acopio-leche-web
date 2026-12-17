<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\EstadoBloqueoCuenta\Bloqueado;
use App\Domain\Repositories\UsuarioRepositorio;
use App\Domain\ResultadoLogin\CredencialesInvalidas;
use App\Domain\ResultadoLogin\CuentaBloqueada;
use App\Domain\ResultadoLogin\Exitoso;
use App\Domain\ResultadoLogin\ResultadoLogin;
use App\Domain\Services\HasherDeContrasena;
use App\Domain\Services\PoliticaBloqueoLogin;

/**
 * Caso de uso de inicio de sesión (RF-01). Reutilizable tal cual desde la futura API: no
 * conoce Livewire, sesiones HTTP ni nada de Laravel salvo el binding de sus dependencias.
 */
final readonly class IniciarSesion
{
    public function __construct(
        private UsuarioRepositorio $usuarios,
        private HasherDeContrasena $hasher,
    ) {}

    public function ejecutar(string $nombreUsuario, string $contrasena, \DateTimeImmutable $ahora): ResultadoLogin
    {
        $usuario = $this->usuarios->buscarPorNombreUsuario($nombreUsuario);

        if ($usuario === null) {
            return new CredencialesInvalidas();
        }

        $estadoBloqueo = PoliticaBloqueoLogin::evaluar($usuario, $ahora);

        if ($estadoBloqueo instanceof Bloqueado) {
            return new CuentaBloqueada($estadoBloqueo->minutosRestantes);
        }

        if (!$this->hasher->verificar($contrasena, $usuario->contrasena)) {
            $this->usuarios->guardar($usuario->conIntentoFallido($ahora));

            return new CredencialesInvalidas();
        }

        $usuario = $usuario->conIntentosReiniciados();
        $this->usuarios->guardar($usuario);

        return new Exitoso($usuario);
    }
}
