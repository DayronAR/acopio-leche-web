<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Usuario>
 *
 * Por defecto produce un ADMINISTRADOR, que es el único rol sin vínculo obligatorio. Los
 * estados acopiador()/productor() añaden el vínculo que exige cada rol: acopiador_id apunta a
 * la ficha de acopiadores (que es la que guarda el centro de acopio), nunca a un centro.
 */
class UsuarioFactory extends Factory
{
    protected $model = Usuario::class;

    public function definition(): array
    {
        return [
            'nombre_usuario' => fake()->unique()->userName(),
            'password' => 'secret',
            'rol' => RolUsuario::ADMINISTRADOR,
            'nombre_completo' => fake()->name(),
            'acopiador_id' => null,
            'proveedor_id' => null,
        ];
    }

    public function acopiador(?Acopiador $acopiador = null): static
    {
        return $this->state([
            'rol' => RolUsuario::ACOPIADOR,
            'acopiador_id' => $acopiador?->id ?? Acopiador::factory(),
        ]);
    }

    public function productor(?Proveedor $proveedor = null): static
    {
        return $this->state([
            'rol' => RolUsuario::PRODUCTOR,
            'proveedor_id' => $proveedor?->id ?? Proveedor::factory(),
        ]);
    }
}
