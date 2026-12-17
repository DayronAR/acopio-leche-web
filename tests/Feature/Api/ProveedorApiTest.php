<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Infrastructure\Persistence\Eloquent\Proveedor;
use App\Infrastructure\Persistence\Eloquent\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Cubre el contrato exacto que consume la app Compose Multiplatform (Ktor): snake_case,
 * `actualizado_en` sin zona horaria, `eliminado` reflejando el soft delete, y que todo el grupo
 * exige token de Sanctum + rol ADMINISTRADOR (ver routes/api.php). Antes de esto, cualquier rol
 * autenticado (p. ej. un ACOPIADOR, que en /api/v1/sync/bajada solo ve sus propios proveedores)
 * podía listar TODO el padrón sin scope, incluidos eliminados, y crear/editar/eliminar cualquiera.
 */
class ProveedorApiTest extends TestCase
{
    use RefreshDatabase;

    private function autenticar(): void
    {
        Sanctum::actingAs(Usuario::factory()->create()); // ADMINISTRADOR por defecto (ver UsuarioFactory)
    }

    private function autenticarComoAcopiador(): void
    {
        Sanctum::actingAs(Usuario::factory()->acopiador()->create());
    }

    private function datosValidos(array $sobrescribir = []): array
    {
        return array_merge([
            'nombre' => 'Juana Mamani',
            'documento' => '12345678',
            'telefono' => '71234567',
            'sector' => 'Sector Norte',
            'entrega_directa_en_planta' => false,
            'numero_vacas' => 5,
            'calificacion' => 'A',
            'activo' => true,
        ], $sobrescribir);
    }

    public function test_index_sin_token_responde_401(): void
    {
        $this->getJson('/api/proveedores')->assertUnauthorized();
    }

    public function test_store_sin_token_responde_401(): void
    {
        $this->postJson('/api/proveedores', $this->datosValidos())->assertUnauthorized();

        $this->assertDatabaseCount('proveedores', 0);
    }

    public function test_update_sin_token_responde_401(): void
    {
        $proveedor = Proveedor::create($this->datosValidos());

        $this->putJson("/api/proveedores/{$proveedor->id}", $this->datosValidos(['nombre' => 'Otro Nombre']))
            ->assertUnauthorized();

        $this->assertDatabaseHas('proveedores', ['id' => $proveedor->id, 'nombre' => 'Juana Mamani']);
    }

    public function test_destroy_sin_token_responde_401(): void
    {
        $proveedor = Proveedor::create($this->datosValidos());

        $this->deleteJson("/api/proveedores/{$proveedor->id}")->assertUnauthorized();

        $this->assertDatabaseHas('proveedores', ['id' => $proveedor->id, 'deleted_at' => null]);
    }

    public function test_acopiador_no_puede_listar_proveedores(): void
    {
        $this->autenticarComoAcopiador();
        Proveedor::create($this->datosValidos());

        $this->getJson('/api/proveedores')->assertForbidden();
    }

    public function test_acopiador_no_puede_crear_proveedores(): void
    {
        $this->autenticarComoAcopiador();

        $this->postJson('/api/proveedores', $this->datosValidos())->assertForbidden();

        $this->assertDatabaseCount('proveedores', 0);
    }

    public function test_acopiador_no_puede_editar_proveedores(): void
    {
        $this->autenticarComoAcopiador();
        $proveedor = Proveedor::create($this->datosValidos());

        $this->putJson("/api/proveedores/{$proveedor->id}", $this->datosValidos(['nombre' => 'Otro Nombre']))
            ->assertForbidden();

        $this->assertDatabaseHas('proveedores', ['id' => $proveedor->id, 'nombre' => 'Juana Mamani']);
    }

    public function test_acopiador_no_puede_eliminar_proveedores(): void
    {
        $this->autenticarComoAcopiador();
        $proveedor = Proveedor::create($this->datosValidos());

        $this->deleteJson("/api/proveedores/{$proveedor->id}")->assertForbidden();

        $this->assertDatabaseHas('proveedores', ['id' => $proveedor->id, 'deleted_at' => null]);
    }

    public function test_index_lista_todos_incluyendo_eliminados(): void
    {
        $this->autenticar();

        $activo = Proveedor::create($this->datosValidos(['nombre' => 'Proveedor Activo']));
        $eliminado = Proveedor::create($this->datosValidos(['nombre' => 'Proveedor Eliminado']));
        $eliminado->delete();

        $respuesta = $this->getJson('/api/proveedores');

        $respuesta->assertOk();
        $respuesta->assertJsonCount(2);

        $porNombre = collect($respuesta->json())->keyBy('nombre');

        $this->assertFalse($porNombre['Proveedor Activo']['eliminado']);
        $this->assertTrue($porNombre['Proveedor Eliminado']['eliminado']);
        $this->assertNotNull($porNombre['Proveedor Eliminado']['actualizado_en']);
    }

    public function test_store_crea_un_proveedor_y_responde_201_con_actualizado_en_del_servidor(): void
    {
        $this->autenticar();

        $respuesta = $this->postJson('/api/proveedores', $this->datosValidos());

        $respuesta->assertCreated();
        $respuesta->assertJsonStructure([
            'id', 'nombre', 'documento', 'telefono', 'sector',
            'entrega_directa_en_planta', 'numero_vacas', 'calificacion',
            'activo', 'actualizado_en', 'eliminado',
        ]);

        $respuesta->assertJson([
            'nombre' => 'Juana Mamani',
            'documento' => '12345678',
            'calificacion' => 'A',
            'eliminado' => false,
        ]);

        $this->assertDatabaseHas('proveedores', ['documento' => '12345678']);

        // ISO-8601 local, sin "Z" ni offset.
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/',
            $respuesta->json('actualizado_en'),
        );
    }

    public function test_store_conserva_el_id_generado_por_el_cliente_offline(): void
    {
        $this->autenticar();

        $idCliente = (string) Str::uuid();

        $respuesta = $this->postJson('/api/proveedores', $this->datosValidos(['id' => $idCliente]));

        $respuesta->assertCreated();
        $respuesta->assertJson(['id' => $idCliente]);
        $this->assertDatabaseHas('proveedores', ['id' => $idCliente]);
    }

    public function test_store_sin_id_genera_uno_en_el_servidor(): void
    {
        $this->autenticar();

        $respuesta = $this->postJson('/api/proveedores', $this->datosValidos());

        $respuesta->assertCreated();
        $this->assertNotEmpty($respuesta->json('id'));
    }

    public function test_update_actualiza_un_proveedor_existente(): void
    {
        $this->autenticar();

        $proveedor = Proveedor::create($this->datosValidos());

        $respuesta = $this->putJson(
            "/api/proveedores/{$proveedor->id}",
            $this->datosValidos(['nombre' => 'Juana Mamani Quispe', 'numero_vacas' => 8]),
        );

        $respuesta->assertOk();
        $respuesta->assertJson([
            'id' => $proveedor->id,
            'nombre' => 'Juana Mamani Quispe',
            'numero_vacas' => 8,
        ]);

        $this->assertDatabaseHas('proveedores', [
            'id' => $proveedor->id,
            'nombre' => 'Juana Mamani Quispe',
        ]);
    }

    public function test_update_de_un_proveedor_inexistente_responde_404(): void
    {
        $this->autenticar();

        $respuesta = $this->putJson('/api/proveedores/'.Str::uuid(), $this->datosValidos());

        $respuesta->assertNotFound();
    }

    public function test_destroy_hace_soft_delete_y_sigue_apareciendo_en_index_con_eliminado_true(): void
    {
        $this->autenticar();

        $proveedor = Proveedor::create($this->datosValidos());

        $respuesta = $this->deleteJson("/api/proveedores/{$proveedor->id}");

        $respuesta->assertOk();
        $respuesta->assertJson([
            'id' => $proveedor->id,
            'eliminado' => true,
        ]);

        $this->assertSoftDeleted('proveedores', ['id' => $proveedor->id]);

        $indice = $this->getJson('/api/proveedores');
        $porId = collect($indice->json())->keyBy('id');

        $this->assertTrue($porId[$proveedor->id]['eliminado']);
    }

    public function test_calificacion_invalida_falla_la_validacion(): void
    {
        $this->autenticar();

        $respuesta = $this->postJson('/api/proveedores', $this->datosValidos(['calificacion' => 'Z']));

        $respuesta->assertStatus(422);
        $respuesta->assertJsonValidationErrors(['calificacion']);
    }

    public function test_nombre_y_documento_son_obligatorios(): void
    {
        $this->autenticar();

        $respuesta = $this->postJson('/api/proveedores', $this->datosValidos(['nombre' => '', 'documento' => '']));

        $respuesta->assertStatus(422);
        $respuesta->assertJsonValidationErrors(['nombre', 'documento']);
    }

    public function test_numero_vacas_debe_ser_entero_no_negativo(): void
    {
        $this->autenticar();

        $respuesta = $this->postJson('/api/proveedores', $this->datosValidos(['numero_vacas' => -1]));

        $respuesta->assertStatus(422);
        $respuesta->assertJsonValidationErrors(['numero_vacas']);
    }
}
