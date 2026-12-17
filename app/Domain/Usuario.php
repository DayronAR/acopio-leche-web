<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\RolUsuario;
use App\Domain\ValueObjects\ContrasenaHash;

/**
 * Cuenta de acceso (RF-01). Traducido desde `data class Usuario` de Usuario.kt.
 *
 * Invariantes (idénticas a las de Kotlin, aplicadas con `require()` allá):
 * - ACOPIADOR requiere acopiadorId: la ficha de acopiadores es la que guarda su centro de
 *   acopio, vehículo y sectores. Esta cuenta solo apunta a ella.
 * - ADMINISTRADOR no está atado a un acopiador concreto (acopiadorId debe ser null).
 * - PRODUCTOR requiere proveedorId, para aislamiento estricto de datos (RN-29).
 * - ENCARGADO_PAGOS y PRODUCTOR_LACTEOS no tienen restricción adicional.
 *
 * intentosFallidos / ultimoIntentoFallidoEn sostienen el bloqueo temporal de cuenta tras 3
 * intentos fallidos consecutivos (RF-01); la política de bloqueo en sí (10 minutos) es lógica
 * de aplicación, no de esta entidad.
 */
final readonly class Usuario
{
    public function __construct(
        public string $id,
        public string $nombreUsuario,
        public ContrasenaHash $contrasena,
        public RolUsuario $rol,
        public string $nombreCompleto,
        public ?string $acopiadorId,
        public ?string $proveedorId = null,
        public int $intentosFallidos = 0,
        public ?\DateTimeImmutable $ultimoIntentoFallidoEn = null,
    ) {
        if (trim($this->nombreUsuario) === '') {
            throw new \InvalidArgumentException('El nombre de usuario no puede estar vacío');
        }

        match ($this->rol) {
            RolUsuario::ACOPIADOR => $this->acopiadorId === null
                ? throw new \InvalidArgumentException('Un usuario ACOPIADOR debe estar vinculado a una ficha de acopiador')
                : null,
            RolUsuario::ADMINISTRADOR => $this->acopiadorId !== null
                ? throw new \InvalidArgumentException('Un usuario ADMINISTRADOR no debe estar vinculado a una ficha de acopiador')
                : null,
            RolUsuario::PRODUCTOR => $this->proveedorId === null
                ? throw new \InvalidArgumentException('Un usuario PRODUCTOR debe estar vinculado a un proveedorId para aislamiento de datos (RN-29)')
                : null,
            RolUsuario::ENCARGADO_PAGOS, RolUsuario::PRODUCTOR_LACTEOS => null,
        };
    }

    /** Nueva instancia con la contraseña reemplazada (creación o restablecimiento). */
    public function conNuevaContrasena(ContrasenaHash $contrasena): self
    {
        return new self(
            id: $this->id,
            nombreUsuario: $this->nombreUsuario,
            contrasena: $contrasena,
            rol: $this->rol,
            nombreCompleto: $this->nombreCompleto,
            acopiadorId: $this->acopiadorId,
            proveedorId: $this->proveedorId,
            intentosFallidos: $this->intentosFallidos,
            ultimoIntentoFallidoEn: $this->ultimoIntentoFallidoEn,
        );
    }

    /** Nueva instancia tras un intento de contraseña incorrecto (RF-01). */
    public function conIntentoFallido(\DateTimeImmutable $ahora): self
    {
        return new self(
            id: $this->id,
            nombreUsuario: $this->nombreUsuario,
            contrasena: $this->contrasena,
            rol: $this->rol,
            nombreCompleto: $this->nombreCompleto,
            acopiadorId: $this->acopiadorId,
            proveedorId: $this->proveedorId,
            intentosFallidos: $this->intentosFallidos + 1,
            ultimoIntentoFallidoEn: $ahora,
        );
    }

    /** Nueva instancia con el contador de intentos fallidos en cero (login exitoso). */
    public function conIntentosReiniciados(): self
    {
        return new self(
            id: $this->id,
            nombreUsuario: $this->nombreUsuario,
            contrasena: $this->contrasena,
            rol: $this->rol,
            nombreCompleto: $this->nombreCompleto,
            acopiadorId: $this->acopiadorId,
            proveedorId: $this->proveedorId,
            intentosFallidos: 0,
            ultimoIntentoFallidoEn: null,
        );
    }
}
