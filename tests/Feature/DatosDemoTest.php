<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatosDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_llena_todas_las_secciones_con_datos_consistentes(): void
    {
        Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);

        $this->artisan('acopio:datos-demo', ['--forzar' => true])->assertSuccessful();

        $this->assertSame(20, Proveedor::count());
        $this->assertSame(4, DB::table('acopiadores')->count());
        $this->assertSame(36, DB::table('rutas_acopio')->count());
        $this->assertSame(4, DB::table('rutas_acopio')->where('estado', 'EN_CURSO')->count());
        $this->assertGreaterThan(130, DB::table("entregas")->count());
        $this->assertSame(26, DB::table('analisis_calidad')->count());
        $this->assertGreaterThan(20, DB::table('liquidaciones')->count());
        $this->assertGreaterThan(10, DB::table('pagos_entrega')->count());
        $this->assertSame(10, DB::table('reclamos')->count());
        $this->assertSame(10, DB::table('reuniones')->count());
        $this->assertSame(20, DB::table('compras')->count());
        $this->assertSame(8, DB::table('productos_venta')->count());
        $this->assertSame(20, DB::table('producciones_derivado')->count());
        $this->assertSame(20, DB::table('ventas')->count());
        $this->assertSame(27, Usuario::count()); // admin + 4 acopiadores + 20 productores + pagos + lácteos
        // Stock nunca negativo y cuadrado con el kárdex de productos.
        $this->assertSame(0, DB::table('productos_venta')->where('stock_propio', '<', 0)->count());
        $this->assertSame(0, DB::table('insumos_lacteos')->where('cantidad_disponible', '<', 0)->count());
    }

    public function test_no_corre_si_ya_hay_datos(): void
    {
        Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
        Proveedor::factory()->create();

        $this->artisan('acopio:datos-demo', ['--forzar' => true])->assertFailed();
        $this->assertSame(1, Proveedor::count());
    }
}
