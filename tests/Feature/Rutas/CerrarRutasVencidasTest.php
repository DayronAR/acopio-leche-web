<?php

declare(strict_types=1);

namespace Tests\Feature\Rutas;

use App\Application\Entregas\SubirEntregaDeCampo;
use App\Application\Rutas\CerrarRutasVencidas;
use App\Application\Rutas\GuardarRutaAcopio;
use App\Domain\Entrega;
use App\Domain\Enums\RolUsuario;
use App\Domain\Enums\Turno;
use App\Domain\EstadoEntrega\Pendiente;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\RutaAcopio;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use App\Livewire\Rutas\Index as RutasIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class CerrarRutasVencidasTest extends TestCase
{
    use RefreshDatabase;

    public function test_cierra_las_rutas_de_dias_pasados_con_lo_recogido_y_deja_la_de_hoy(): void
    {
        $acopiador = Acopiador::factory()->create();
        $centro = CentroAcopio::factory()->create();
        $proveedor = Proveedor::factory()->create();
        $ayer = new \DateTimeImmutable('yesterday');
        $vieja = app(GuardarRutaAcopio::class)->ejecutar(null, 'Ayer', $acopiador->id, $centro->id, $ayer, [['proveedorId' => $proveedor->id, 'ubicacionProveedorId' => null]]);
        $deHoy = app(GuardarRutaAcopio::class)->ejecutar(null, 'Hoy', $acopiador->id, $centro->id, new \DateTimeImmutable('today'), [['proveedorId' => $proveedor->id, 'ubicacionProveedorId' => null]]);
        app(SubirEntregaDeCampo::class)->ejecutar(new Entrega((string) Str::uuid(), $proveedor->id, $acopiador->id, $centro->id, $ayer, Turno::MANANA, 32.5, new Pendiente, 0));

        $this->assertSame(1, app(CerrarRutasVencidas::class)->ejecutar(new \DateTimeImmutable('today')));

        $cerrada = RutaAcopio::find($vieja->id);
        $this->assertSame('FINALIZADA', $cerrada->estado->value);
        $this->assertEquals(32.5, (float) $cerrada->volumen_descargado_litros);
        $this->assertSame($ayer->format('Y-m-d').' 23:59', $cerrada->fecha_hora_cierre->format('Y-m-d H:i'));
        $this->assertSame('EN_CURSO', RutaAcopio::find($deHoy->id)->estado->value);
    }

    public function test_al_abrir_rutas_en_la_web_se_cierran_solas(): void
    {
        $this->actingAs(Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]));
        $ruta = app(GuardarRutaAcopio::class)->ejecutar(null, 'Vieja', Acopiador::factory()->create()->id, CentroAcopio::factory()->create()->id, new \DateTimeImmutable('-3 days'), []);

        Livewire::test(RutasIndex::class);

        $this->assertSame('FINALIZADA', RutaAcopio::find($ruta->id)->estado->value);
    }
}
