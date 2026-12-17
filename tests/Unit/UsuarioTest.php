<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Acopiador;
use App\Domain\Enums\RolUsuario;
use App\Domain\Usuario;
use App\Domain\ValueObjects\ContrasenaHash;
use App\Domain\ValueObjects\Sector;
use App\Domain\ValueObjects\Vehiculo;
use PHPUnit\Framework\TestCase;

/**
 * Invariantes de App\Domain\Usuario tras mover el centro de acopio a la ficha de Acopiador:
 * la cuenta guarda acopiadorId, y el centro cuelga de la ficha.
 */
class UsuarioTest extends TestCase
{
    private function usuario(RolUsuario $rol, ?string $acopiadorId = null, ?string $proveedorId = null): Usuario
    {
        return new Usuario(
            id: 'u-1',
            nombreUsuario: 'prueba',
            contrasena: new ContrasenaHash('$2y$04$'.str_repeat('a', 53)),
            rol: $rol,
            nombreCompleto: 'Persona de Prueba',
            acopiadorId: $acopiadorId,
            proveedorId: $proveedorId,
        );
    }

    public function test_acopiador_exige_ficha_de_acopiador(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('ficha de acopiador');

        $this->usuario(RolUsuario::ACOPIADOR);
    }

    public function test_acopiador_con_ficha_es_valido(): void
    {
        $this->assertSame('a-1', $this->usuario(RolUsuario::ACOPIADOR, acopiadorId: 'a-1')->acopiadorId);
    }

    public function test_administrador_no_puede_tener_ficha_de_acopiador(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->usuario(RolUsuario::ADMINISTRADOR, acopiadorId: 'a-1');
    }

    public function test_productor_exige_proveedor(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->usuario(RolUsuario::PRODUCTOR);
    }

    public function test_las_copias_conservan_la_ficha_vinculada(): void
    {
        $usuario = $this->usuario(RolUsuario::ACOPIADOR, acopiadorId: 'a-1');

        $this->assertSame('a-1', $usuario->conIntentoFallido(new \DateTimeImmutable())->acopiadorId);
        $this->assertSame('a-1', $usuario->conIntentosReiniciados()->acopiadorId);
        $this->assertSame('a-1', $usuario->conNuevaContrasena(new ContrasenaHash('$2y$04$'.str_repeat('b', 53)))->acopiadorId);
    }

    public function test_el_acopiador_exige_centro_de_acopio(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('centro de acopio');

        new Acopiador(
            id: 'a-1',
            nombre: 'Pedro Chambi',
            centroAcopioId: '',
            vehiculo: Vehiculo::MOTOCARGA,
            sectoresAsignados: [Sector::NORTE],
        );
    }
}
