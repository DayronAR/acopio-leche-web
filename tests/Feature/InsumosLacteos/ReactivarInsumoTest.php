<?php

declare(strict_types=1);

namespace Tests\Feature\InsumosLacteos;

use App\Application\InsumosLacteos\DarDeBajaInsumo;
use App\Application\InsumosLacteos\ReactivarInsumo;
use App\Domain\Enums\TipoEventoInsumo;
use App\Domain\Exceptions\TransicionEstadoInsumoInvalidaException;
use App\Infrastructure\Persistence\Eloquent\EventoEstadoInsumo;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactivarInsumoTest extends TestCase
{
    use RefreshDatabase;

    public function test_bloquea_reactivar_un_insumo_ya_activo(): void
    {
        $insumo = InsumoLacteo::factory()->create();
        $usuario = Usuario::factory()->create();

        $this->expectException(TransicionEstadoInsumoInvalidaException::class);

        app(ReactivarInsumo::class)->ejecutar($insumo->id, $usuario->id);
    }

    public function test_reactiva_un_insumo_dado_de_baja_y_registra_el_evento_de_auditoria(): void
    {
        $insumo = InsumoLacteo::factory()->create(['cantidad_disponible' => 0.0]);
        $usuario = Usuario::factory()->create();

        app(DarDeBajaInsumo::class)->ejecutar($insumo->id, $usuario->id);
        $this->assertFalse((bool) $insumo->refresh()->activo);

        app(ReactivarInsumo::class)->ejecutar($insumo->id, $usuario->id);

        $this->assertTrue((bool) $insumo->refresh()->activo);

        $evento = EventoEstadoInsumo::where('insumo_id', $insumo->id)
            ->where('tipo', TipoEventoInsumo::REACTIVACION->value)
            ->firstOrFail();
        $this->assertSame($usuario->id, $evento->usuario_id);

        // El evento de la baja original sigue existiendo: append-only, no se reemplaza.
        $this->assertSame(2, EventoEstadoInsumo::where('insumo_id', $insumo->id)->count());
    }
}
