<?php

declare(strict_types=1);

namespace Tests\Feature\Rutas;

use App\Application\Rutas\CerrarRuta;
use App\Application\Rutas\GuardarRutaAcopio;
use App\Application\Rutas\MoverProveedorEntreRutas;
use App\Domain\Entrega as EntregaDominio;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\Turno;
use App\Domain\EstadoEntrega\Pendiente;
use App\Domain\Exceptions\ProveedorDuplicadoEnRutaException;
use App\Domain\Exceptions\ProveedorNoEstaEnLaRutaException;
use App\Domain\Exceptions\ProveedorYaEnOtraRutaVigenteException;
use App\Domain\Repositories\EntregaRepositorio;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\ParadaRuta;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Rutas\Index as RutasIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Regla confirmada por el usuario: un proveedor no puede repetirse en la misma ruta, ni estar
 * en dos rutas EN_CURSO a la vez — GLOBAL, sin importar fecha ni acopiador. Reemplaza la
 * variante de la Fase 1 ("solo por fecha", con RutaAcopio sin turno), que dejaba pasar al mismo
 * proveedor en rutas de fechas distintas al mismo tiempo — ese fue justamente el bug reportado.
 * La única forma de cambiar a un proveedor de ruta es "Mover a otra ruta" (MoverProveedorEntreRutas).
 */
class ExclusividadProveedorEnRutaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]));
    }

    /**
     * @param  list<string>  $proveedorIds
     * @return list<array{proveedorId: string, ubicacionProveedorId: ?string}>
     */
    private function paradasDe(array $proveedorIds): array
    {
        return array_map(fn (string $id) => ['proveedorId' => $id, 'ubicacionProveedorId' => null], $proveedorIds);
    }

    public function test_duplicado_en_la_misma_ruta_es_rechazado(): void
    {
        $proveedor = Proveedor::factory()->create();
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        $this->expectException(ProveedorDuplicadoEnRutaException::class);

        app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: $this->paradasDe([$proveedor->id, $proveedor->id]),
        );
    }

    public function test_duplicado_en_la_misma_ruta_no_deja_nada_guardado(): void
    {
        $proveedor = Proveedor::factory()->create();
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        try {
            app(GuardarRutaAcopio::class)->ejecutar(
                id: null,
                nombre: 'Ruta Norte',
                acopiadorId: $acopiador->id,
                centroSectorId: $centro->id,
                fecha: new \DateTimeImmutable('2026-09-22'),
                paradasEnOrden: $this->paradasDe([$proveedor->id, $proveedor->id]),
            );
        } catch (ProveedorDuplicadoEnRutaException) {
            // esperado
        }

        $this->assertSame(0, RutaAcopio::count());
        $this->assertSame(0, ParadaRuta::count());
    }

    public function test_proveedor_en_otra_ruta_vigente_es_rechazado_y_el_mensaje_nombra_la_ruta(): void
    {
        $proveedor = Proveedor::factory()->create(['nombre' => 'Rosa Quispe']);
        $acopiadorA = Acopiador::factory()->create(['nombre' => 'Julio Mamani']);
        $acopiadorB = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiadorA->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: $this->paradasDe([$proveedor->id]),
        );

        try {
            app(GuardarRutaAcopio::class)->ejecutar(
                id: null,
                nombre: 'Ruta Sur',
                acopiadorId: $acopiadorB->id,
                centroSectorId: $centro->id,
                fecha: new \DateTimeImmutable('2026-09-22'),
                paradasEnOrden: $this->paradasDe([$proveedor->id]),
            );
            $this->fail('Se esperaba ProveedorYaEnOtraRutaVigenteException.');
        } catch (ProveedorYaEnOtraRutaVigenteException $e) {
            $this->assertStringContainsString('Rosa Quispe', $e->getMessage());
            $this->assertStringContainsString('Ruta Norte', $e->getMessage());
            $this->assertStringContainsString('Julio Mamani', $e->getMessage());
        }

        $this->assertSame(1, RutaAcopio::count()); // "Ruta Sur" nunca se creó
    }

    public function test_selector_no_permite_elegir_al_proveedor_ya_ocupado(): void
    {
        $proveedor = Proveedor::factory()->create(['nombre' => 'Rosa Quispe']);
        $acopiadorA = Acopiador::factory()->create(['nombre' => 'Julio Mamani']);
        $centro = CentroAcopio::factory()->create();

        app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiadorA->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: $this->paradasDe([$proveedor->id]),
        );

        Livewire::test(RutasIndex::class)
            ->call('nuevo')
            ->set('fecha', '2026-09-22')
            ->assertSee('En ruta «Ruta Norte» de Julio Mamani')
            ->set('proveedorParaAgregar', $proveedor->id)
            ->call('agregarParada')
            ->assertHasErrors('proveedorParaAgregar')
            ->assertSet('paradas', []);
    }

    public function test_mismo_proveedor_en_otra_fecha_si_se_permite_aunque_la_ruta_anterior_siga_en_curso(): void
    {
        // Regla por día (confirmada por el usuario): estar en la ruta del 22 no impide la del 23.
        $proveedor = Proveedor::factory()->create();
        $centro = CentroAcopio::factory()->create();

        foreach (['2026-09-22', '2026-09-23'] as $fecha) {
            app(GuardarRutaAcopio::class)->ejecutar(
                id: null,
                nombre: "Ruta {$fecha}",
                acopiadorId: Acopiador::factory()->create()->id,
                centroSectorId: $centro->id,
                fecha: new \DateTimeImmutable($fecha),
                paradasEnOrden: $this->paradasDe([$proveedor->id]),
            );
        }

        $this->assertSame(2, RutaAcopio::count());
    }

    public function test_selector_al_editar_no_marca_como_ocupados_a_los_proveedores_de_la_propia_ruta(): void
    {
        $proveedor = Proveedor::factory()->create(['nombre' => 'Rosa Quispe']);
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        $ruta = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: $this->paradasDe([$proveedor->id]),
        );

        $test = Livewire::test(RutasIndex::class)
            ->call('editar', $ruta->id)
            ->assertDontSee('En ruta «Ruta Norte»');
        $this->assertSame([$proveedor->id], array_column($test->get('paradas'), 'proveedorId'));

        // Quitarlo y volver a agregarlo (mismo caso de uso que el selector) no debe rechazarlo
        // como "ya ocupado" — es su propia ruta.
        $test->call('quitarParada', 0)
            ->set('proveedorParaAgregar', $proveedor->id)
            ->call('agregarParada')
            ->assertHasNoErrors();
        $this->assertSame([$proveedor->id], array_column($test->get('paradas'), 'proveedorId'));
    }

    public function test_editar_la_misma_ruta_no_se_topa_consigo_misma(): void
    {
        $proveedor = Proveedor::factory()->create();
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        $ruta = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: $this->paradasDe([$proveedor->id]),
        );

        // Re-guardar la MISMA ruta con el mismo proveedor no debe rechazarse a sí misma.
        app(GuardarRutaAcopio::class)->ejecutar(
            id: $ruta->id,
            nombre: 'Ruta Norte (renombrada)',
            acopiadorId: $acopiador->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: $this->paradasDe([$proveedor->id]),
        );

        $this->assertSame('Ruta Norte (renombrada)', RutaAcopio::find($ruta->id)->nombre);
    }

    public function test_mover_a_otra_ruta_conserva_el_historial_de_entregas(): void
    {
        $proveedor = Proveedor::factory()->create();
        $acopiadorA = Acopiador::factory()->create();
        $acopiadorB = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        $rutaOrigen = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Origen',
            acopiadorId: $acopiadorA->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: $this->paradasDe([$proveedor->id]),
        );
        $rutaDestino = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Destino',
            acopiadorId: $acopiadorB->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-23'),
            paradasEnOrden: $this->paradasDe([]),
        );

        $entregaId = (string) Str::uuid();
        app(EntregaRepositorio::class)->guardar(new EntregaDominio(
            id: $entregaId,
            proveedorId: $proveedor->id,
            acopiadorId: null,
            centroAcopioId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-20'),
            turno: Turno::MANANA,
            volumenLitros: 25.0,
            estado: new Pendiente,
            cantidadPorongos: 2,
        ));

        app(MoverProveedorEntreRutas::class)->ejecutar(
            proveedorId: $proveedor->id,
            rutaOrigenId: $rutaOrigen->id,
            rutaDestinoId: $rutaDestino->id,
        );

        $entrega = Entrega::findOrFail($entregaId);
        $this->assertSame($proveedor->id, $entrega->proveedor_id);
        $this->assertSame(25.0, (float) $entrega->volumen_litros);

        $this->assertSame(0, ParadaRuta::where('ruta_acopio_id', $rutaOrigen->id)->where('proveedor_id', $proveedor->id)->count());
        $this->assertSame(1, ParadaRuta::where('ruta_acopio_id', $rutaDestino->id)->where('proveedor_id', $proveedor->id)->count());
    }

    public function test_mover_un_proveedor_que_no_esta_en_la_ruta_origen_es_rechazado(): void
    {
        $proveedorEnRuta = Proveedor::factory()->create();
        $proveedorAjeno = Proveedor::factory()->create(['nombre' => 'Ajeno a la ruta']);
        $acopiadorA = Acopiador::factory()->create();
        $acopiadorB = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        $rutaOrigen = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Origen',
            acopiadorId: $acopiadorA->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: $this->paradasDe([$proveedorEnRuta->id]),
        );
        $rutaDestino = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Destino',
            acopiadorId: $acopiadorB->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-23'),
            paradasEnOrden: $this->paradasDe([]),
        );

        try {
            app(MoverProveedorEntreRutas::class)->ejecutar(
                proveedorId: $proveedorAjeno->id,
                rutaOrigenId: $rutaOrigen->id,
                rutaDestinoId: $rutaDestino->id,
            );
            $this->fail('Se esperaba ProveedorNoEstaEnLaRutaException.');
        } catch (ProveedorNoEstaEnLaRutaException $e) {
            $this->assertStringContainsString('Ajeno a la ruta', $e->getMessage());
            $this->assertStringContainsString('Ruta Origen', $e->getMessage());
        }

        $this->assertSame(0, ParadaRuta::where('ruta_acopio_id', $rutaDestino->id)->count());
    }

    public function test_mover_a_una_ruta_que_ya_lo_tiene_es_rechazado(): void
    {
        // Con la regla GLOBAL, esto ya no es alcanzable desde el flujo normal (GuardarRutaAcopio
        // nunca dejaría que el destino tuviera al proveedor mientras el origen también lo
        // tiene) — solo puede pasar con datos ya corruptos de antes de esta corrección, como los
        // que encontramos en la base local. Se arma ese estado a mano para probar que "Mover a
        // otra ruta" lo rechaza con un mensaje claro en vez de romperse con un error 500.
        $proveedor = Proveedor::factory()->create();
        $acopiadorA = Acopiador::factory()->create();
        $acopiadorB = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        $rutaOrigen = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Origen',
            acopiadorId: $acopiadorA->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: $this->paradasDe([$proveedor->id]),
        );
        $rutaDestino = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Destino',
            acopiadorId: $acopiadorB->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-23'),
            paradasEnOrden: $this->paradasDe([]),
        );

        // Corrompe el destino a mano (bypass deliberado de GuardarRutaAcopio).
        ParadaRuta::create([
            'ruta_acopio_id' => $rutaDestino->id,
            'orden' => 1,
            'proveedor_id' => $proveedor->id,
        ]);

        $this->expectException(ProveedorDuplicadoEnRutaException::class);

        app(MoverProveedorEntreRutas::class)->ejecutar(
            proveedorId: $proveedor->id,
            rutaOrigenId: $rutaOrigen->id,
            rutaDestinoId: $rutaDestino->id,
        );
    }

    public function test_desactivar_la_ruta_deja_al_proveedor_disponible_para_otra(): void
    {
        $proveedor = Proveedor::factory()->create();
        $acopiadorA = Acopiador::factory()->create();
        $acopiadorB = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        $ruta = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Norte',
            acopiadorId: $acopiadorA->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: $this->paradasDe([$proveedor->id]),
        );

        app(CerrarRuta::class)->ejecutar(
            rutaId: $ruta->id,
            volumenDescargadoLitros: 120.0,
            fechaHoraCierre: new \DateTimeImmutable('2026-09-22 18:00:00'),
        );

        // Con la ruta FINALIZADA, el proveedor queda libre para una ruta nueva.
        $rutaNueva = app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta Sur',
            acopiadorId: $acopiadorB->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-25'),
            paradasEnOrden: $this->paradasDe([$proveedor->id]),
        );

        $this->assertCount(1, $rutaNueva->paradas);
    }

    public function test_una_segunda_transaccion_que_llega_despues_ve_la_ocupacion_ya_confirmada(): void
    {
        // Simula el peor caso de una carrera entre dos administradores: la transacción A ya
        // COMMITEÓ por completo (reservó al proveedor) antes de que la transacción B empiece su
        // propia verificación — B debe encontrarlo ocupado, sin importar en qué orden llegaron
        // las peticiones HTTP originales. (SQLite en memoria de los tests no soporta bloqueo de
        // filas real entre conexiones concurrentes; esto prueba la garantía que SÍ es observable
        // aquí: la validación relee el estado persistido, no una copia en memoria desactualizada.)
        $proveedor = Proveedor::factory()->create();
        $acopiadorA = Acopiador::factory()->create();
        $acopiadorB = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();

        app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta A',
            acopiadorId: $acopiadorA->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: $this->paradasDe([$proveedor->id]),
        );

        $this->expectException(ProveedorYaEnOtraRutaVigenteException::class);

        app(GuardarRutaAcopio::class)->ejecutar(
            id: null,
            nombre: 'Ruta B',
            acopiadorId: $acopiadorB->id,
            centroSectorId: $centro->id,
            fecha: new \DateTimeImmutable('2026-09-22'),
            paradasEnOrden: $this->paradasDe([$proveedor->id]),
        );
    }
}
