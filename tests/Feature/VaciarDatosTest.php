<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\Acopiador;
use App\Infrastructure\Persistence\Eloquent\CentroAcopio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo;
use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VaciarDatosTest extends TestCase
{
    use RefreshDatabase;

    public function test_borra_todo_y_deja_solo_las_cuentas_de_administracion(): void
    {
        $admin = Usuario::factory()->create(['rol' => RolUsuario::ADMINISTRADOR]);
        $pagos = Usuario::factory()->create(['rol' => RolUsuario::ENCARGADO_PAGOS]);
        $acopiador = Usuario::factory()->acopiador(Acopiador::factory()->create())->create();
        Proveedor::factory()->count(3)->create();
        CentroAcopio::factory()->create();
        InsumoLacteo::factory()->create();
        $acopiador->createToken('celular');
        $antes = $this->getJson('/up')->headers->get('X-Datos-Generacion') ?? \App\Support\GeneracionDatos::actual();

        $this->artisan('acopio:vaciar-datos', ['--forzar' => true])->assertSuccessful();

        $this->assertNotSame($antes, \App\Support\GeneracionDatos::actual());

        $this->assertEqualsCanonicalizing([$admin->id, $pagos->id], Usuario::pluck('id')->all());
        $this->assertSame(0, Proveedor::count());
        $this->assertSame(0, Acopiador::count());
        $this->assertSame(0, CentroAcopio::count());
        $this->assertSame(0, InsumoLacteo::count());
        $this->assertSame(0, DB::table('personal_access_tokens')->count());
        // La configuración mínima vuelve: rangos de calidad y series de comprobante.
        $this->assertGreaterThan(0, DB::table('rangos_calidad')->count());
        $this->assertGreaterThan(0, DB::table('series_comprobante')->count());
    }

    public function test_sin_escribir_borrar_no_borra_nada(): void
    {
        Proveedor::factory()->create();

        $this->artisan('acopio:vaciar-datos')
            ->expectsQuestion('Para confirmar escribe BORRAR', 'no')
            ->assertFailed();

        $this->assertSame(1, Proveedor::count());
    }

    public function test_la_api_manda_la_generacion_de_los_datos_en_cada_respuesta(): void
    {
        $this->postJson('/api/v1/auth/login', ['usuario' => 'nadie', 'contrasena' => 'x', 'dispositivo' => 'x'])
            ->assertHeader('X-Datos-Generacion', \App\Support\GeneracionDatos::actual());
    }
}
