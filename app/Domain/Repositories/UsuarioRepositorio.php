<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Usuario;

/**
 * Puerto de persistencia para Usuario. La implementación concreta (Eloquent/MySQL) vive en
 * Infrastructure, para que mañana la API reutilice los mismos casos de uso sin cambiarlos.
 */
interface UsuarioRepositorio
{
    public function guardar(Usuario $usuario): void;

    public function buscarPorId(string $id): ?Usuario;

    public function buscarPorNombreUsuario(string $nombreUsuario): ?Usuario;

    public function existeNombreUsuario(string $nombreUsuario): bool;

    /** @return list<Usuario> */
    public function listarTodos(): array;
}
