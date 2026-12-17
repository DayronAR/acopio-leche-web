<?php

declare(strict_types=1);

namespace Tests\Feature\Pantallas;

use App\Application\Compras\RegistrarCompra;
use App\Application\InsumosLacteos\CrearInsumoLacteo;
use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\UnidadMedida;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Compras\Index as ComprasIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Smoke test de las pantallas de compras e inventario — que carguen sin excepciones, y un
 * recorrido completo por pantalla de registrar/anular.
 */
class SmokePantallasComprasEInventarioTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Usuario
    {
        $admin = Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
        $this->actingAs($admin);

        return $admin;
    }

    public function test_pantallas_de_compras_cargan_y_permiten_registrar_y_anular(): void
    {
        $admin = $this->admin();

        $insumo = app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Cuajo en polvo',
            unidadMedida: UnidadMedida::GRAMO,
            precioPorUnidad: 0.80,
            stockMinimo: 5,
            cantidadInicial: 50,
            origenIngreso: OrigenIngresoInsumo::COMPRA,
        );

        $this->get(route('compras.index'))->assertOk();
        $this->get(route('compras.crear'))->assertRedirect(route('compras.index', ['crear' => 1]));

        $compra = app(RegistrarCompra::class)->ejecutar(
            numeroComprobante: 'F001-000001',
            lineas: [['insumoId' => $insumo->id, 'cantidad' => 30, 'costoUnitario' => 1.00]],
            fecha: now()->toImmutable(),
            usuarioId: $admin->id,
        );

        Livewire::test(ComprasIndex::class)
            ->assertSee('F001-000001')
            ->call('abrirModalAnular', $compra->id)
            ->set('motivoAnulacion', 'Producto no coincide con el pedido')
            ->call('confirmarAnular')
            ->assertHasNoErrors();
    }

    public function test_pantallas_de_inventario_cargan_sin_excepciones(): void
    {
        $this->admin();

        app(CrearInsumoLacteo::class)->ejecutar(
            nombreInsumo: 'Cuajo en polvo',
            unidadMedida: UnidadMedida::GRAMO,
            precioPorUnidad: 0.80,
            stockMinimo: 5,
            cantidadInicial: 50,
            origenIngreso: OrigenIngresoInsumo::COMPRA,
        );

        $this->get(route('inventario.index'))->assertOk();
        $this->get(route('inventario.kardex'))->assertOk();
    }

    public function test_rol_no_autorizado_recibe_403_en_compras(): void
    {
        $this->actingAs(Usuario::factory()->acopiador()->create());

        $this->get(route('compras.index'))->assertForbidden();
        $this->get(route('inventario.index'))->assertForbidden();
    }
}
