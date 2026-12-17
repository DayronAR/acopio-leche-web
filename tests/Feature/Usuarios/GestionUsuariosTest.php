<?php

declare(strict_types=1);

namespace Tests\Feature\Usuarios;

use App\Domain\Enums\RolUsuario;
use App\Domain\ValueObjects\Sector;
use App\Domain\ValueObjects\Vehiculo;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Usuarios\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Cubre el flujo completo de cuentas tras mover centroAcopioId de Usuario a Acopiador: la
 * tabla users ya NO tiene centro_acopio_id, la cuenta ACOPIADOR apunta a una ficha de
 * acopiadores y es esa ficha la que guarda el centro.
 *
 * Usuarios\Crear y Usuarios\Editar se fusionaron en Usuarios\Index (rediseño a modales, ver
 * conversación). "Crear cuenta" ya no redirige a una pantalla con la credencial: cierra el
 * modal y muestra el mismo banner de página que ya usaba "Restablecer contraseña"
 * (<x-credencial-generada>) — se verifica leyendo $bannerContrasena, no un "creado"/redirect.
 */
class GestionUsuariosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
    }

    public function test_la_tabla_users_no_tiene_columna_centro_acopio_id(): void
    {
        $this->assertFalse(\Schema::hasColumn('users', 'centro_acopio_id'));
        $this->assertTrue(\Schema::hasColumn('users', 'acopiador_id'));
        $this->assertTrue(\Schema::hasColumn('acopiadores', 'centro_acopio_id'));
    }

    public function test_crea_un_acopiador_con_ficha_nueva_y_la_ficha_aparece_en_acopiadores(): void
    {
        $centro = CentroAcopio::factory()->create(['nombre' => 'Centro Huata Norte']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreCompleto', 'Pedro Chambi Quispe')
            ->set('nombreUsuario', 'pchambi')
            ->set('rol', RolUsuario::ACOPIADOR->value)
            ->set('acopiadorId', Index::FICHA_NUEVA)
            ->set('fichaCentroAcopioId', $centro->id)
            ->set('fichaVehiculo', Vehiculo::MOTOCARGA)
            ->set('fichaSectores', [Sector::NORTE])
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false)
            ->assertSet('bannerNombreUsuario', 'pchambi');

        $usuario = Usuario::where('nombre_usuario', 'pchambi')->firstOrFail();

        $this->assertNotNull($usuario->acopiador_id);
        $this->assertSame('Pedro Chambi Quispe', $usuario->acopiador->nombre);
        $this->assertSame($centro->id, $usuario->acopiador->centro_acopio_id);
        $this->assertSame([Sector::NORTE], $usuario->acopiador->sectores_asignados);

        // La ficha recién creada se lista en la sección de Acopiadores.
        Livewire::actingAs($this->admin())
            ->test(\App\Livewire\Acopiadores\Index::class)
            ->assertSee('Pedro Chambi Quispe')
            ->assertSee('Centro Huata Norte');
    }

    public function test_crea_un_acopiador_vinculando_una_ficha_existente(): void
    {
        $ficha = Acopiador::factory()->create(['nombre' => 'Ficha Existente']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreCompleto', 'Rosa Quispe Mamani')
            ->set('nombreUsuario', 'rquispe')
            ->set('rol', RolUsuario::ACOPIADOR->value)
            ->set('acopiadorId', $ficha->id)
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame($ficha->id, Usuario::where('nombre_usuario', 'rquispe')->firstOrFail()->acopiador_id);
        $this->assertSame(1, Acopiador::count(), 'No debe crear una ficha extra al vincular una existente.');
    }

    public function test_un_acopiador_sin_ficha_no_se_guarda(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreCompleto', 'Sin Ficha')
            ->set('nombreUsuario', 'sinficha')
            ->set('rol', RolUsuario::ACOPIADOR->value)
            ->call('guardar')
            ->assertHasErrors('acopiadorId')
            ->assertSet('mostrarFormulario', true);

        $this->assertSame(0, Usuario::where('nombre_usuario', 'sinficha')->count());
    }

    public function test_la_ficha_no_queda_huerfana_si_el_nombre_de_usuario_ya_existe(): void
    {
        Usuario::factory()->create(['nombre_usuario' => 'ocupado']);
        $centro = CentroAcopio::factory()->create();

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreCompleto', 'Duplicado')
            ->set('nombreUsuario', 'ocupado')
            ->set('rol', RolUsuario::ACOPIADOR->value)
            ->set('acopiadorId', Index::FICHA_NUEVA)
            ->set('fichaCentroAcopioId', $centro->id)
            ->set('fichaVehiculo', Vehiculo::TURBON)
            ->set('fichaSectores', [Sector::SUR])
            ->call('guardar')
            ->assertHasErrors('nombreUsuario');

        $this->assertSame(0, Acopiador::count());
    }

    public function test_crea_un_productor_vinculado_a_su_proveedor(): void
    {
        $proveedor = Proveedor::factory()->create(['nombre' => 'Elsa Condori Apaza']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreCompleto', 'Elsa Condori Apaza')
            ->set('nombreUsuario', 'econdori')
            ->set('rol', RolUsuario::PRODUCTOR->value)
            ->set('proveedorId', $proveedor->id)
            ->call('guardar')
            ->assertHasNoErrors();

        $usuario = Usuario::where('nombre_usuario', 'econdori')->firstOrFail();

        $this->assertSame($proveedor->id, $usuario->proveedor_id);
        $this->assertNull($usuario->acopiador_id);
    }

    public function test_crea_un_administrador_sin_vinculo(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreCompleto', 'Ana Flores')
            ->set('nombreUsuario', 'aflores')
            ->set('rol', RolUsuario::ADMINISTRADOR->value)
            ->call('guardar')
            ->assertHasNoErrors();

        $usuario = Usuario::where('nombre_usuario', 'aflores')->firstOrFail();

        $this->assertNull($usuario->acopiador_id);
        $this->assertNull($usuario->proveedor_id);
    }

    public function test_edita_el_nombre_y_la_ficha_de_un_acopiador(): void
    {
        $otraFicha = Acopiador::factory()->create(['nombre' => 'Ficha Destino']);
        $usuario = Usuario::factory()->acopiador()->create(['nombre_usuario' => 'acopiador1']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $usuario->id)
            ->assertSet('acopiadorId', $usuario->acopiador_id)
            ->set('nombreCompleto', 'Nombre Corregido')
            ->set('acopiadorId', $otraFicha->id)
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false);

        $usuario->refresh();

        $this->assertSame('Nombre Corregido', $usuario->nombre_completo);
        $this->assertSame($otraFicha->id, $usuario->acopiador_id);
    }

    public function test_editar_un_administrador_no_escribe_ningun_vinculo(): void
    {
        $usuario = Usuario::factory()->create(['nombre_usuario' => 'admin1', 'nombre_completo' => 'Admin Uno']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $usuario->id)
            ->set('nombreCompleto', 'Admin Renombrado')
            ->call('guardar')
            ->assertHasNoErrors();

        $usuario->refresh();

        $this->assertSame('Admin Renombrado', $usuario->nombre_completo);
        $this->assertNull($usuario->acopiador_id);
    }

    public function test_cambiar_de_productor_a_administrador_limpia_el_vinculo(): void
    {
        $usuario = Usuario::factory()->productor()->create(['nombre_usuario' => 'productor1']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $usuario->id)
            ->set('rol', RolUsuario::ADMINISTRADOR->value)
            ->call('guardar')
            ->assertHasNoErrors();

        $usuario->refresh();

        $this->assertSame(RolUsuario::ADMINISTRADOR, $usuario->rol);
        $this->assertNull($usuario->proveedor_id);
        $this->assertNull($usuario->acopiador_id);
    }

    public function test_editar_no_permite_duplicar_el_nombre_de_usuario(): void
    {
        Usuario::factory()->create(['nombre_usuario' => 'tomado']);
        $usuario = Usuario::factory()->create(['nombre_usuario' => 'libre']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $usuario->id)
            ->set('nombreUsuario', 'tomado')
            ->call('guardar')
            ->assertHasErrors('nombreUsuario');

        $this->assertSame('libre', $usuario->refresh()->nombre_usuario);
    }

    public function test_restablecer_contrasena_guarda_sin_tocar_centro_acopio_id(): void
    {
        $usuario = Usuario::factory()->acopiador()->create();
        $hashAnterior = $usuario->password;

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('restablecer', $usuario->id)
            ->assertHasNoErrors();

        $this->assertNotSame($hashAnterior, $usuario->refresh()->password);
        $this->assertNotNull($usuario->acopiador_id);
    }

    public function test_el_listado_muestra_la_ficha_y_su_centro(): void
    {
        $centro = CentroAcopio::factory()->create(['nombre' => 'Centro Sur']);
        $ficha = Acopiador::factory()->create(['nombre' => 'Julio Mamani', 'centro_acopio_id' => $centro->id]);
        Usuario::factory()->acopiador($ficha)->create(['nombre_completo' => 'Julio Mamani']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->assertSee('Julio Mamani')
            ->assertSee('Centro Sur');
    }
}
