<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Application\InsumosLacteos\CrearInsumoLacteo;
use App\Domain\Enums\CategoriaProductoDerivado;
use App\Domain\Enums\UnidadMedida;
use App\Domain\IngredienteReceta;
use App\Domain\Receta;
use App\Domain\Repositories\RecetaRepositorio;
use App\Infrastructure\Persistence\Eloquent\InsumoLacteo as InsumoLacteoEloquent;
use App\Infrastructure\Persistence\Eloquent\Receta as RecetaEloquent;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * NO se ejecuta con `php artisan db:seed` por defecto (ver DatabaseSeeder), igual que
 * DemoOperacionSeeder. Ejecutar aparte con:
 *
 *   php artisan db:seed --class=RecetaDemoSeeder
 *
 * Crea una receta de QUESO FRESCO **de referencia** (con sus insumos) para poder ver
 * funcionando el costeo, el descuento de stock y el registro de producción sin esperar a que
 * el productor de lácteos entregue la receta real de la planta.
 *
 * IMPORTANTE — nada inventado pasa por dato real (mismo criterio que el OCR simulado, ver
 * App\Domain\Enums\OrigenDatoAnalisis): los ingredientes, cantidades, tiempos y precios de acá
 * son valores aproximados de cualquier queso fresco genérico, NO la receta ni los costos reales
 * de la planta de Huata. Por eso:
 *   - la receta se guarda con `esDemostracion: true` (ver Receta) y su nombre lleva "(DEMO)",
 *     así se advierte en cualquier pantalla que la liste (índice, ficha, selector de
 *     producción) sin que dependa de leer el flag a mano;
 *   - los insumos de ejemplo llevan "(demo)" en el nombre por la misma razón: sus precios
 *     también son referenciales, no los que paga esta planta.
 * Pide los datos reales al productor de lácteos antes de usar esta receta para producir de
 * verdad, o crea una receta nueva con sus cantidades y precios reales.
 *
 * No se le crea un ProductoVenta (eso solo pasa al fijarle un precio desde la Ficha técnica, ver
 * App\Livewire\Recetas\Ficha) — una receta de demostración no debería quedar vendible.
 */
class RecetaDemoSeeder extends Seeder
{
    private const NOMBRE_RECETA = 'Queso fresco (DEMO)';

    public function __construct(
        private readonly CrearInsumoLacteo $crearInsumo,
        private readonly RecetaRepositorio $recetas,
    ) {}

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command->error('RecetaDemoSeeder no puede ejecutarse en producción (APP_ENV=production): crea una receta e insumos de demostración, no datos reales de la planta.');

            return;
        }

        if (RecetaEloquent::where('nombre_producto', self::NOMBRE_RECETA)->exists()) {
            $this->command->info('La receta de demostración ya existe, no se vuelve a crear.');

            return;
        }

        // Cantidades POR UNIDAD (Fase 1.5: la receta ya no tiene rendimiento/tanda — esto es lo
        // que lleva UN queso fresco individual): referencia aproximada de cualquier queso fresco
        // genérico, no la receta real de la planta.
        $lecheId = $this->sembrarInsumo('Leche cruda (demo)', UnidadMedida::LITRO, precioPorUnidad: 1.70, stockMinimo: 20, cantidadInicial: 200);
        $cuajoId = $this->sembrarInsumo('Cuajo en polvo (demo)', UnidadMedida::GRAMO, precioPorUnidad: 0.80, stockMinimo: 20, cantidadInicial: 100);
        $salId = $this->sembrarInsumo('Sal (demo)', UnidadMedida::GRAMO, precioPorUnidad: 0.01, stockMinimo: 200, cantidadInicial: 2000);
        $cloruroId = $this->sembrarInsumo('Cloruro de calcio (demo)', UnidadMedida::GRAMO, precioPorUnidad: 0.05, stockMinimo: 40, cantidadInicial: 400);

        $receta = new Receta(
            id: (string) Str::uuid(),
            nombreProducto: self::NOMBRE_RECETA,
            categoria: CategoriaProductoDerivado::QUESO,
            tiempoPreparacionMinutos: 60,
            tiempoProcesoMinutos: 240,
            temperaturaConservacion: '2-6 °C',
            ingredientes: [
                new IngredienteReceta(id: (string) Str::uuid(), insumoId: $lecheId, cantidad: 2.5),
                new IngredienteReceta(id: (string) Str::uuid(), insumoId: $cuajoId, cantidad: 0.5),
                new IngredienteReceta(id: (string) Str::uuid(), insumoId: $salId, cantidad: 5),
                new IngredienteReceta(id: (string) Str::uuid(), insumoId: $cloruroId, cantidad: 1),
            ],
            activa: true,
            esDemostracion: true,
        );

        $this->recetas->guardar($receta);

        $this->command->info('Receta de demostración creada: "Queso fresco (DEMO)". Cantidades y precios de referencia, NO la receta real de la planta.');
    }

    private function sembrarInsumo(string $nombre, UnidadMedida $unidad, float $precioPorUnidad, float $stockMinimo, float $cantidadInicial): string
    {
        $existente = InsumoLacteoEloquent::where('nombre_insumo', $nombre)->first();

        if ($existente !== null) {
            return $existente->id;
        }

        return $this->crearInsumo->ejecutar(
            nombreInsumo: $nombre,
            unidadMedida: $unidad,
            precioPorUnidad: $precioPorUnidad,
            stockMinimo: $stockMinimo,
            cantidadInicial: $cantidadInicial,
        )->id;
    }
}
