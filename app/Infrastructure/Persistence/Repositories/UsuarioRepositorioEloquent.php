<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Repositories\UsuarioRepositorio;
use App\Domain\Usuario as UsuarioDominio;
use App\Domain\ValueObjects\ContrasenaHash;
use App\Infrastructure\Persistence\Eloquent\Usuario as UsuarioEloquent;

final class UsuarioRepositorioEloquent implements UsuarioRepositorio
{
    public function guardar(UsuarioDominio $usuario): void
    {
        $modelo = UsuarioEloquent::find($usuario->id) ?? new UsuarioEloquent();

        $modelo->id = $usuario->id;
        $modelo->nombre_usuario = $usuario->nombreUsuario;
        $modelo->password = $usuario->contrasena->hash;
        $modelo->rol = $usuario->rol;
        $modelo->nombre_completo = $usuario->nombreCompleto;
        $modelo->acopiador_id = $usuario->acopiadorId;
        $modelo->proveedor_id = $usuario->proveedorId;
        $modelo->intentos_fallidos = $usuario->intentosFallidos;
        $modelo->ultimo_intento_fallido_en = $usuario->ultimoIntentoFallidoEn;
        $modelo->save();
    }

    public function buscarPorId(string $id): ?UsuarioDominio
    {
        $modelo = UsuarioEloquent::find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function buscarPorNombreUsuario(string $nombreUsuario): ?UsuarioDominio
    {
        $modelo = UsuarioEloquent::where('nombre_usuario', $nombreUsuario)->first();

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function existeNombreUsuario(string $nombreUsuario): bool
    {
        return UsuarioEloquent::where('nombre_usuario', $nombreUsuario)->exists();
    }

    public function listarTodos(): array
    {
        return UsuarioEloquent::orderBy('nombre_completo')
            ->get()
            ->map(fn (UsuarioEloquent $modelo) => $this->aDominio($modelo))
            ->all();
    }

    private function aDominio(UsuarioEloquent $modelo): UsuarioDominio
    {
        return new UsuarioDominio(
            id: $modelo->id,
            nombreUsuario: $modelo->nombre_usuario,
            contrasena: new ContrasenaHash($modelo->password),
            rol: $modelo->rol,
            nombreCompleto: $modelo->nombre_completo,
            acopiadorId: $modelo->acopiador_id,
            proveedorId: $modelo->proveedor_id,
            intentosFallidos: $modelo->intentos_fallidos,
            ultimoIntentoFallidoEn: $modelo->ultimo_intento_fallido_en?->toDateTimeImmutable(),
        );
    }
}
