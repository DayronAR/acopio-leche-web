<?php

declare(strict_types=1);

namespace Tests\Feature\Proveedores;

use App\Application\Proveedores\DarDeBajaUbicacionProveedor;
use App\Application\Proveedores\GuardarProveedor;
use App\Application\Proveedores\GuardarUbicacionProveedor;
use App\Domain\Enums\CalificacionProveedor;
use App\Domain\Enums\RolUsuario;
use App\Domain\Exceptions\DebeElegirNuevaUbicacionActualException;
use App\Domain\Exceptions\UltimaUbicacionActivaException;
use App\Domain\ValueObjects\Sector;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\UbicacionProveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Proveedores\Ficha;
use App\Livewire\Proveedores\Index;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): un proveedor puede
 * tener varias ubicaciones (rota de zona según temporada); exactamente una activa es la ACTUAL.
 */
class UbicacionesProveedorTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        $admin = Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
        $this->actingAs($admin);

        return $admin;
    }

    public function test_crear_proveedor_sin_ubicacion_es_rechazado(): void
    {
        $this->admin();

        $this->expectException(\InvalidArgumentException::class);

        app(GuardarProveedor::class)->ejecutar(
            id: null,
            nombre: 'Juana Mamani',
            documento: '12345678',
            telefono: '71234567',
            sector: Sector::NORTE,
            entregaDirectaEnPlanta: false,
            numeroVacas: 5,
            calificacion: CalificacionProveedor::A,
            activo: true,
        );
    }

    public function test_crear_proveedor_sin_ubicacion_desde_el_formulario_web_es_rechazado(): void
    {
        $this->admin();

        Livewire::test(Index::class)
            ->call('nuevo')
            ->set('nombre', 'Juana Mamani')
            ->set('documento', '12345678')
            ->set('telefono', '71234567')
            ->set('sector', Sector::NORTE)
            ->set('numeroVacas', '5')
            ->call('guardar')
            ->assertHasErrors(['latitudInicial', 'longitudInicial']);

        $this->assertSame(0, Proveedor::where('documento', '12345678')->count());
    }

    public function test_proveedor_con_dos_ubicaciones_tiene_exactamente_una_actual(): void
    {
        $this->admin();
        $proveedor = Proveedor::factory()->create();

        app(GuardarUbicacionProveedor::class)->ejecutar(
            id: null,
            proveedorId: $proveedor->id,
            nombre: 'Estancia temporada de lluvias',
            latitud: -15.70,
            longitud: -69.90,
            referencia: null,
            marcarComoActual: true,
        );

        $activas = UbicacionProveedor::where('proveedor_id', $proveedor->id)->where('activa', true)->get();
        $this->assertCount(2, $activas);
        $this->assertSame(1, $activas->where('actual', true)->count());
    }

    public function test_dar_de_baja_la_ultima_ubicacion_activa_es_rechazada(): void
    {
        $this->admin();
        $proveedor = Proveedor::factory()->create();
        $unica = UbicacionProveedor::where('proveedor_id', $proveedor->id)->firstOrFail();

        $this->expectException(UltimaUbicacionActivaException::class);

        app(DarDeBajaUbicacionProveedor::class)->ejecutar($unica->id);
    }

    public function test_dar_de_baja_la_actual_con_dos_o_mas_activas_restantes_sin_elegir_es_rechazado(): void
    {
        $this->admin();
        $proveedor = Proveedor::factory()->create();
        $actual = UbicacionProveedor::where('proveedor_id', $proveedor->id)->where('actual', true)->firstOrFail();

        app(GuardarUbicacionProveedor::class)->ejecutar(null, $proveedor->id, 'Ubicación B', -15.71, -69.91, null, false);
        app(GuardarUbicacionProveedor::class)->ejecutar(null, $proveedor->id, 'Ubicación C', -15.72, -69.92, null, false);

        $this->expectException(DebeElegirNuevaUbicacionActualException::class);

        app(DarDeBajaUbicacionProveedor::class)->ejecutar($actual->id, nuevaActualId: null);
    }

    public function test_dar_de_baja_la_actual_eligiendo_la_nueva_actual_funciona(): void
    {
        $this->admin();
        $proveedor = Proveedor::factory()->create();
        $actual = UbicacionProveedor::where('proveedor_id', $proveedor->id)->where('actual', true)->firstOrFail();

        $b = app(GuardarUbicacionProveedor::class)->ejecutar(null, $proveedor->id, 'Ubicación B', -15.71, -69.91, null, false);
        app(GuardarUbicacionProveedor::class)->ejecutar(null, $proveedor->id, 'Ubicación C', -15.72, -69.92, null, false);

        app(DarDeBajaUbicacionProveedor::class)->ejecutar($actual->id, nuevaActualId: $b->id);

        $this->assertFalse(UbicacionProveedor::find($actual->id)->activa);
        $this->assertTrue(UbicacionProveedor::find($b->id)->actual);
    }

    public function test_dar_de_baja_la_actual_con_exactamente_una_activa_restante_la_promueve_sola(): void
    {
        $this->admin();
        $proveedor = Proveedor::factory()->create();
        $actual = UbicacionProveedor::where('proveedor_id', $proveedor->id)->where('actual', true)->firstOrFail();

        $b = app(GuardarUbicacionProveedor::class)->ejecutar(null, $proveedor->id, 'Ubicación B', -15.71, -69.91, null, false);

        app(DarDeBajaUbicacionProveedor::class)->ejecutar($actual->id, nuevaActualId: null);

        $this->assertFalse(UbicacionProveedor::find($actual->id)->activa);
        $this->assertTrue(UbicacionProveedor::find($b->id)->actual);
    }

    public function test_coordenadas_fuera_de_rango_son_rechazadas(): void
    {
        $this->admin();
        $proveedor = Proveedor::factory()->create();

        $this->expectException(\InvalidArgumentException::class);

        app(GuardarUbicacionProveedor::class)->ejecutar(
            id: null,
            proveedorId: $proveedor->id,
            nombre: 'Ubicación inválida',
            latitud: 95.0,
            longitud: -69.90,
            referencia: null,
            marcarComoActual: false,
        );
    }

    public function test_proveedor_existente_sin_ubicacion_se_puede_ver_pero_su_edicion_la_exige(): void
    {
        $this->admin();
        $proveedor = Proveedor::factory()->sinUbicacion()->create();

        $this->assertSame(0, UbicacionProveedor::where('proveedor_id', $proveedor->id)->count());

        Livewire::test(Ficha::class, ['proveedor' => $proveedor->id])->assertOk();

        Livewire::test(Index::class)
            ->call('editar', $proveedor->id)
            ->assertSet('necesitaUbicacion', true)
            ->set('telefono', '70000000')
            ->call('guardar')
            ->assertHasErrors(['latitudInicial', 'longitudInicial']);

        Livewire::test(Index::class)
            ->call('editar', $proveedor->id)
            ->set('telefono', '70000000')
            ->set('nombreUbicacionInicial', 'Ubicación principal')
            ->set('latitudInicial', -15.75)
            ->set('longitudInicial', -69.95)
            ->call('guardar')
            ->assertHasNoErrors();

        $this->assertSame(1, UbicacionProveedor::where('proveedor_id', $proveedor->id)->count());
    }

    public function test_rol_no_administrador_no_ve_coordenadas_de_proveedores(): void
    {
        $this->actingAs(Usuario::factory()->acopiador()->create());
        $proveedor = Proveedor::factory()->create();

        $this->get(route('proveedores.ficha', $proveedor->id))->assertForbidden();
        $this->get(route('proveedores.editar', $proveedor->id))->assertForbidden();
        $this->get(route('proveedores.crear'))->assertForbidden();
    }
}
