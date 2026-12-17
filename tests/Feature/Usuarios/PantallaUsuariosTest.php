<?php

declare(strict_types=1);

namespace Tests\Feature\Usuarios;

use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Usuarios\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Usuarios migrado al modal único (Fase 2 del rediseño, ver conversación): mismo patrón que
 * Acopiadores, con una diferencia — "Crear cuenta" no puede cerrar el modal y ya. La regla del
 * dominio (una contraseña temporal que solo se puede mostrar una vez, RNF-02) sigue intacta:
 * el modal se cierra igual que en cualquier otra pantalla, y el banner
 * <x-credencial-generada> ya existente (antes solo para "Restablecer contraseña") aparece en la
 * página. Los casos de negocio (roles, fichas de acopiador, etc.) están en GestionUsuariosTest;
 * este archivo cubre el contrato de la pantalla/modal en sí.
 */
class PantallaUsuariosTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        return Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
    }

    public function test_nuevo_abre_el_modal_con_los_campos_del_formulario(): void
    {
        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false)
            ->assertSee('Nuevo usuario')
            ->assertSeeHtml('wire:model="nombreCompleto"')
            ->assertSeeHtml('wire:model="nombreUsuario"')
            ->assertSeeHtml('wire:model.live="rol"');
    }

    public function test_guardar_datos_validos_crea_la_cuenta_cierra_el_modal_y_muestra_el_banner_con_la_credencial(): void
    {
        $test = Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreCompleto', 'Ana Flores')
            ->set('nombreUsuario', 'aflores')
            ->set('rol', RolUsuario::ADMINISTRADOR->value)
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false)
            ->assertSet('bannerNombreUsuario', 'aflores');

        $this->assertDatabaseHas('users', ['nombre_usuario' => 'aflores']);
        // El banner con la contraseña temporal reemplaza al modal — el listado ya la muestra.
        $test->assertSee('Ana Flores');
        $test->assertDontSee('role="dialog"', false);
    }

    public function test_datos_invalidos_muestra_el_error_y_el_modal_sigue_abierto(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('nuevo')
            ->set('nombreCompleto', 'Sin Usuario')
            ->set('nombreUsuario', '')
            ->set('rol', RolUsuario::ADMINISTRADOR->value)
            ->call('guardar')
            ->assertHasErrors(['nombreUsuario' => 'required'])
            ->assertSet('mostrarFormulario', true)
            ->assertSee('role="dialog"', false);

        // Solo el admin que actúa en el test — no se creó ninguna cuenta nueva.
        $this->assertSame(1, Usuario::count());
    }

    public function test_editar_abre_el_modal_con_los_datos_cargados(): void
    {
        $usuario = Usuario::factory()->create([
            'nombre_completo' => 'Julio Mamani Ticona',
            'nombre_usuario' => 'jmamani',
        ]);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $usuario->id)
            ->assertSet('mostrarFormulario', true)
            ->assertSet('usuarioIdEditar', $usuario->id)
            ->assertSet('nombreCompleto', 'Julio Mamani Ticona')
            ->assertSet('nombreUsuario', 'jmamani')
            ->assertSee('Editar usuario');
    }

    public function test_editar_guarda_los_cambios_sin_crear_una_cuenta_nueva_ni_mostrar_banner(): void
    {
        $usuario = Usuario::factory()->create(['nombre_completo' => 'Nombre Antiguo']);

        Livewire::actingAs($this->admin())
            ->test(Index::class)
            ->call('editar', $usuario->id)
            ->set('nombreCompleto', 'Nombre Nuevo')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('mostrarFormulario', false)
            ->assertSet('bannerContrasena', null);

        $this->assertSame('Nombre Nuevo', $usuario->refresh()->nombre_completo);
        // El admin que actúa en el test + el usuario editado — ninguna cuenta nueva.
        $this->assertSame(2, Usuario::count());
    }

    public function test_la_ruta_crear_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('usuarios.crear'))
            ->assertRedirect(route('usuarios.index', ['crear' => 1]));

        $this->get(route('usuarios.index', ['crear' => 1]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Nuevo usuario');
    }

    public function test_la_ruta_editar_antigua_redirige_al_listado_con_el_modal_abierto(): void
    {
        $this->actingAs($this->admin());
        $usuario = Usuario::factory()->create(['nombre_completo' => 'Elsa Condori Apaza']);

        $this->get(route('usuarios.editar', $usuario->id))
            ->assertRedirect(route('usuarios.index', ['editar' => $usuario->id]));

        $this->get(route('usuarios.index', ['editar' => $usuario->id]))
            ->assertOk()
            ->assertSee('role="dialog"', false)
            ->assertSee('Editar usuario');
    }

    public function test_solo_administrador_puede_acceder(): void
    {
        $this->actingAs(Usuario::factory()->acopiador()->create());

        $this->get(route('usuarios.index'))->assertForbidden();
        $this->get(route('usuarios.crear'))->assertForbidden();
    }
}
