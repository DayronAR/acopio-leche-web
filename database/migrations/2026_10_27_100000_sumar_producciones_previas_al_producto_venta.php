<?php

declare(strict_types=1);

use App\Application\ProductosVenta\SumarProduccionesSinStock;
use App\Domain\Repositories\ProductoVentaRepositorio;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Corrige los datos que ya quedaron mal: producciones registradas antes de que su receta tuviera
 * producto de venta (no sumaron stock, y al anularlas el sistema creía que "ya se vendieron").
 * Les suma ese stock a su producto con su movimiento PRODUCCION. Idempotente; sin vuelta atrás
 * (deshacerlo restaría stock que ya pudo venderse).
 */
return new class extends Migration
{
    public function up(): void
    {
        $sumar = app(SumarProduccionesSinStock::class);
        $productos = app(ProductoVentaRepositorio::class);

        DB::transaction(function () use ($sumar, $productos) {
            foreach ($productos->listarTodos() as $producto) {
                $sumar->ejecutar($producto);
            }
        });
    }

    public function down(): void {}
};
