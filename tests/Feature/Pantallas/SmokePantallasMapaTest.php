<?php

declare(strict_types=1);

namespace Tests\Feature\Pantallas;

use App\Application\Rutas\GuardarRutaAcopio;
use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\UbicacionProveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Rutas\Index as RutasIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): el componente <x-mapa>
 * (Leaflet + OpenStreetMap) renderiza sin excepciones y solo dentro de pantallas ADMINISTRADOR.
 */
class SmokePantallasMapaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        $admin = Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
        $this->actingAs($admin);

        return $admin;
    }

    public function test_ficha_de_ruta_con_paradas_renderiza_el_mapa_con_los_datos_de_las_paradas(): void
    {
        $this->admin();
        $proveedor = Proveedor::factory()->create(['nombre' => 'Rosa Quispe Mamani']);
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();
        $ubicacion = UbicacionProveedor::where('proveedor_id', $proveedor->id)->firstOrFail();

        $ruta = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: [['proveedorId' => $proveedor->id, 'ubicacionProveedorId' => null]],
        );

        $respuesta = $this->get(route('rutas.index', ['editar' => $ruta->id]));

        $respuesta->assertOk();
        $respuesta->assertSee('mapaLeaflet', false);
        $respuesta->assertSee('leaflet.min.js', false);
        $respuesta->assertSee('Rosa Quispe Mamani', false);
        $respuesta->assertSee((string) $ubicacion->latitud, false);
        // El contenedor debe aislar los z-index internos de Leaflet (panes 400-700,
        // controles 1000) para que no se salgan por encima de un modal (ver
        // resources/views/components/mapa.blade.php).
        $respuesta->assertSee('isolate', false);
    }

    public function test_editar_ruta_muestra_el_modal_mover_a_otra_ruta_por_encima_del_mapa_de_la_pagina(): void
    {
        $this->admin();
        $proveedor = Proveedor::factory()->create();
        $otroProveedor = Proveedor::factory()->create();
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        $ruta = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: [
                ['proveedorId' => $proveedor->id, 'ubicacionProveedorId' => null],
                ['proveedorId' => $otroProveedor->id, 'ubicacionProveedorId' => null],
            ],
        );

        Livewire::actingAs($this->admin())
            ->test(RutasIndex::class)
            ->call('editar', $ruta->id)
            ->call('abrirModalMover', $proveedor->id)
            ->assertSee('mapaLeaflet', false)
            ->assertSee('isolate', false)
            // El modal ("Mover a otra ruta") debe quedar en un z-index claramente por encima
            // de los controles de Leaflet (1000) y del propio mapa, no solo de contenido
            // normal de la página — ver resources/views/components/modal.blade.php.
            ->assertSee('z-[1100]', false)
            ->assertSee('z-[1110]', false);
    }

    public function test_pantalla_de_proveedor_nuevo_renderiza_el_mapa_para_seleccionar_ubicacion(): void
    {
        $this->admin();

        $this->get(route('proveedores.crear'))
            ->assertRedirect(route('proveedores.index', ['crear' => 1]));

        $this->get(route('proveedores.index', ['crear' => 1]))
            ->assertOk()
            ->assertSee('mapaLeaflet', false)
            ->assertSee('seleccionar', false)
            ->assertSee('isolate', false);
    }

    public function test_rol_no_administrador_no_puede_ver_las_pantallas_con_mapa(): void
    {
        $this->actingAs(Usuario::factory()->acopiador()->create());

        $this->get(route('rutas.crear'))->assertForbidden();
        $this->get(route('centros-acopio.crear'))->assertForbidden();
        $this->get(route('acopiadores.crear'))->assertForbidden();
        $this->get(route('proveedores.crear'))->assertForbidden();
    }
}
