<?php

declare(strict_types=1);

namespace Tests\Feature\InsumosLacteos;

use App\Application\InsumosLacteos\RegistrarIngresoInsumo;
use App\Domain\Exceptions\InsumoInactivoException;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrarIngresoInsumoTest extends TestCase
{
    use RefreshDatabase;

    public function test_bloquea_registrar_un_ingreso_manual_a_un_insumo_dado_de_baja(): void
    {
        $insumo = InsumoLacteo::factory()->create(['activo' => false, 'cantidad_disponible' => 5.0]);

        try {
            app(RegistrarIngresoInsumo::class)->ejecutar(
                insumoId: $insumo->id,
                cantidad: 10.0,
                precioUnitario: 5.0,
                fecha: now()->toImmutable(),
            );
            $this->fail('Se esperaba InsumoInactivoException.');
        } catch (InsumoInactivoException) {
            // esperado
        }

        $this->assertSame(5.0, (float) $insumo->refresh()->cantidad_disponible);
    }
}
