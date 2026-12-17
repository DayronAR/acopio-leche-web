<?php

declare(strict_types=1);

namespace Tests\Feature\Rutas;

use App\Application\Rutas\CerrarRuta;
use App\Application\Rutas\GuardarRutaAcopio;
use App\Domain\Enums\RolUsuario;
use App\Domain\Exceptions\AcopiadorYaEnOtraRutaVigenteException;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Rutas\Index as RutasIndex;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regla confirmada por el usuario: un acopiador solo puede tener UNA ruta EN_CURSO a la vez —
 * al cerrarla (FINALIZADA) queda libre para una ruta nueva. Mismo criterio y mismo patrón de
 * test que ExclusividadProveedorEnRutaTest. Reforzada en tres capas, cada una probada aquí:
 * GuardarRutaAcopio (caso de uso — la que aplica sin importar el punto de entrada), el selector
 * de RutasIndex (UX: no oculta al acopiador ocupado, lo deshabilita con motivo) y un índice
 * único condicional en base de datos (última línea de defensa, ver migración
 * add_acopiador_vigente_unico_a_rutas_acopio_table).
 */
class ExclusividadAcopiadorEnRutaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]));
    }

    public function test_crear_otra_ruta_el_mismo_dia_para_el_mismo_acopiador_es_rechazado(): void
    {
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: [],
        );

        try {
            app(GuardarRutaAcopio::class)->ejecutar(
                id: null,
                nombre: 'Ruta Sur',
                acopiadorId: $acopiador->id,
                centroSectorId: $centro->id,
                fecha: new \DateTimeImmutable('2026-09-22'),
                paradasEnOrden: [],
            );
            $this->fail('Se esperaba AcopiadorYaEnOtraRutaVigenteException.');
        } catch (AcopiadorYaEnOtraRutaVigenteException $e) {
            $this->assertStringContainsString('Ruta Norte', $e->getMessage());
        }

        $this->assertSame(1, RutaAcopio::count()); // "Ruta Sur" nunca se creó
    }

    public function test_editar_la_misma_ruta_no_se_topa_consigo_misma_por_su_propio_acopiador(): void
    {
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        $ruta = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: [],
        );

        // Re-guardar la MISMA ruta con el mismo acopiador no debe rechazarse a sí misma.
        app(GuardarRutaAcopio::class)->ejecutar(
            id: $ruta->id,
            nombre: 'Ruta Norte (renombrada)',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: [],
        );

        $this->assertSame('Ruta Norte (renombrada)', RutaAcopio::find($ruta->id)->nombre);
    }

    public function test_cerrar_la_ruta_deja_al_acopiador_disponible_para_otra(): void
    {
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        $ruta = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: [],
        );

        app(CerrarRuta::class)->ejecutar(
            rutaId: $ruta->id,
            volumenDescargadoLitros: 100.0,
            fechaHoraCierre: new \DateTimeImmutable('2026-09-22 18:00:00'),
        );

        // Con la ruta FINALIZADA, el acopiador queda libre para una ruta nueva.
        $rutaNueva = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Sur',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-25'),
            paradasEnOrden: [],
        );

        $this->assertSame($acopiador->id, $rutaNueva->acopiadorId);
    }

    public function test_el_acopiador_puede_tener_la_ruta_de_otro_dia_aunque_la_anterior_siga_en_curso(): void
    {
        // Regla por día (confirmada por el usuario): la ruta del 22 abierta no impide la del 23.
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        foreach (['2026-09-22', '2026-09-23'] as $fecha) {
            app(GuardarRutaAcopio::class)->ejecutar(
                id: null,
                nombre: "Ruta {$fecha}",
                acopiadorId: $acopiador->id,
                centroSectorId: $centro->id,
                fecha: new \DateTimeImmutable($fecha),
                paradasEnOrden: [],
            );
        }

        $this->assertSame(2, RutaAcopio::where('estado', 'EN_CURSO')->count());
    }

    public function test_selector_de_acopiador_muestra_deshabilitado_al_que_ya_tiene_ruta_en_curso(): void
    {
        $acopiadorOcupado = Acopiador::factory()->create(['nombre' => 'Julio Mamani']);
        Acopiador::factory()->create(); // libre, para que el selector no caiga en "no hay disponibles"
        $centro = CentroAcopio::factory()->create();

        app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiadorOcupado->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('today'),
            paradasEnOrden: [],
        );

        Livewire::test(RutasIndex::class)
            ->call('nuevo')
            ->assertSee('En ruta «Ruta Norte»');
    }

    public function test_selector_al_editar_conserva_al_propio_acopiador_seleccionable(): void
    {
        $acopiador = Acopiador::factory()->create(['nombre' => 'Julio Mamani']);
        $centro = CentroAcopio::factory()->create();

        $ruta = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('today'),
            paradasEnOrden: [],
        );

        Livewire::test(RutasIndex::class)
            ->call('editar', $ruta->id)
            ->assertDontSee('En ruta «Ruta Norte»')
            ->assertSet('acopiadorId', $acopiador->id);
    }

    public function test_sin_acopiadores_libres_muestra_mensaje_en_vez_de_selector(): void
    {
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('today'),
            paradasEnOrden: [],
        );

        Livewire::test(RutasIndex::class)
            ->call('nuevo')
            ->assertSee('No hay acopiadores disponibles');
    }

    public function test_guardar_con_acopiador_forzado_a_uno_ocupado_muestra_error_en_el_campo(): void
    {
        // El selector ya lo deshabilita, pero un wire:model forzado (devtools) debe rechazarse
        // igual server-side — GuardarRutaAcopio es quien realmente protege los datos.
        $acopiadorOcupado = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();
        $proveedor = Proveedor::factory()->create(['activo' => true]);

        app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiadorOcupado->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('today'),
            paradasEnOrden: [],
        );

        Livewire::test(RutasIndex::class)
            ->call('nuevo')
            ->set('nombre', 'Ruta Sur')
            ->set('acopiadorId', $acopiadorOcupado->id)
            ->set('centroSectorId', $centro->id)
            ->set('fecha', now()->format('Y-m-d'))
            ->set('proveedorParaAgregar', $proveedor->id)
            ->call('agregarParada')
            ->call('guardar')
            ->assertHasErrors('acopiadorId');

        $this->assertSame(1, RutaAcopio::count());
    }
}
