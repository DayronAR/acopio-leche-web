<?php

declare(strict_types=1);

namespace Tests\Feature\Rutas;

use App\Application\Proveedores\GuardarUbicacionProveedor;
use App\Application\Rutas\GuardarRutaAcopio;
use App\Domain\Enums\RolUsuario;
use App\Domain\Exceptions\ProveedorSinUbicacionActivaException;
use App\Domain\Exceptions\UbicacionNoPerteneceAlProveedorException;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\ParadaRuta;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\UbicacionProveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): cada parada guarda la
 * ubicación del proveedor al momento de agregarla — por defecto la ACTUAL, congelada como en
 * el costo de una producción/venta ya registrada.
 */
class UbicacionEnParadaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]));
    }

    public function test_la_parada_toma_la_ubicacion_actual_por_defecto(): void
    {
        $proveedor = Proveedor::factory()->create();
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();
        $actual = UbicacionProveedor::where('proveedor_id', $proveedor->id)->where('actual', true)->firstOrFail();

        $ruta = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: [['proveedorId' => $proveedor->id, 'ubicacionProveedorId' => null]],
        );

        $this->assertSame($actual->id, $ruta->paradas[0]->ubicacionProveedorId);
    }

    public function test_cambiar_la_ubicacion_actual_no_altera_una_ruta_ya_armada(): void
    {
        $proveedor = Proveedor::factory()->create();
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();
        $ubicacionOriginal = UbicacionProveedor::where('proveedor_id', $proveedor->id)->where('actual', true)->firstOrFail();

        $ruta = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: [['proveedorId' => $proveedor->id, 'ubicacionProveedorId' => null]],
        );

        // El proveedor rota de zona: se agrega una nueva ubicación y se marca como actual.
        app(GuardarUbicacionProveedor::class)->ejecutar(
            id: null,
            proveedorId: $proveedor->id,
            nombre: 'Estancia temporada de lluvias',
            latitud: -15.70,
            longitud: -69.90,
            referencia: null,
            marcarComoActual: true,
        );

        $parada = ParadaRuta::where('ruta_acopio_id', $ruta->id)->where('proveedor_id', $proveedor->id)->firstOrFail();
        $this->assertSame($ubicacionOriginal->id, $parada->ubicacion_proveedor_id);
    }

    public function test_proveedor_sin_ubicacion_no_se_puede_agregar_a_una_ruta(): void
    {
        $proveedor = Proveedor::factory()->sinUbicacion()->create();
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        $this->expectException(ProveedorSinUbicacionActivaException::class);

        app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: [['proveedorId' => $proveedor->id, 'ubicacionProveedorId' => null]],
        );

        $this->assertSame(0, ParadaRuta::count());
    }

    public function test_ubicacion_indicada_explicitamente_que_no_pertenece_al_proveedor_es_rechazada(): void
    {
        $proveedorA = Proveedor::factory()->create();
        $proveedorB = Proveedor::factory()->create();
        $ubicacionDeB = UbicacionProveedor::where('proveedor_id', $proveedorB->id)->firstOrFail();
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        $this->expectException(UbicacionNoPerteneceAlProveedorException::class);

        app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: [['proveedorId' => $proveedorA->id, 'ubicacionProveedorId' => $ubicacionDeB->id]],
        );
    }
}
