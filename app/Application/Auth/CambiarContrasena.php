<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\Exceptions\CambioContrasenaInvalidoException;
use App\Domain\Exceptions\UsuarioNoEncontradoException;
use App\Domain\Repositories\UsuarioRepositorio;
use App\Domain\Services\HasherDeContrasena;

/**
 * El propio usuario cambia su contraseña (la temporal que le dio el administrador, o la que ya
 * tenía): exige la actual y que la nueva tenga al menos 8 caracteres con letras y números y sea
 * distinta. Se guarda con el hash de Laravel (bcrypt), igual que al crear la cuenta. Quien llama
 * decide qué otras sesiones cerrar (la web y la API lo hacen distinto).
 */
final readonly class CambiarContrasena
{
    public const LONGITUD_MINIMA = 8;

    public function __construct(
        private UsuarioRepositorio $usuarios,
        private HasherDeContrasena $hasher,
    ) {}

    public function ejecutar(string $usuarioId, string $actual, string $nueva): void
    {
        $usuario = $this->usuarios->buscarPorId($usuarioId)
            ?? throw new UsuarioNoEncontradoException($usuarioId);

        if (! $this->hasher->verificar($actual, $usuario->contrasena)) {
            throw new CambioContrasenaInvalidoException('actual', 'La contraseña actual no es correcta.');
        }

        if (mb_strlen($nueva) < self::LONGITUD_MINIMA || ! preg_match('/\pL/u', $nueva) || ! preg_match('/\d/', $nueva)) {
            throw new CambioContrasenaInvalidoException('nueva', 'La nueva contraseña debe tener al menos '.self::LONGITUD_MINIMA.' caracteres, con letras y números.');
        }

        if ($nueva === $actual) {
            throw new CambioContrasenaInvalidoException('nueva', 'La nueva contraseña debe ser distinta de la actual.');
        }

        $this->usuarios->guardar($usuario->conNuevaContrasena($this->hasher->hash($nueva)));
    }
}
