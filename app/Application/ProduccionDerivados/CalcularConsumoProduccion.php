<?php

declare(strict_types=1);

namespace App\Application\ProduccionDerivados;

use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Domain\Repositories\RecetaRepositorio;
use App\Domain\ValueObjects\RequerimientoInsumo;

/**
 * Cuánto de cada insumo hace falta para producir las líneas pedidas (una o más recetas, cada una
 * con su cantidad de unidades), contra el stock disponible ahora mismo. Si dos o más líneas usan
 * el mismo insumo, sus cantidades se SUMAN antes de compararlas con lo disponible — evaluarlas
 * por separado dejaría pasar el caso donde ninguna línea individualmente excede el stock pero la
 * suma sí (mismo bug que ya corrigieron en CalcularLineasVenta, ver su docblock).
 *
 * La pantalla de registrar producción la usa dos veces: para la vista previa mientras se arma el
 * detalle (sin efectos), y RegistrarProduccionDerivado la reutiliza para decidir si bloquea o
 * descuenta — una sola fórmula, no dos que puedan divergir.
 *
 * `Ingrediente::cantidad` es "por 1 unidad" (ver Receta), así que el consumo de una línea es
 * cantidad-por-unidad × cantidadUnidades de esa línea. Todo se acumula con bcmath (nunca con el
 * operador `*` de float): cantidadUnidades es siempre un entero, así que el resultado tiene como
 * máximo los mismos decimales que la cantidad por unidad — bcmath lo da exacto, sin el ruido
 * binario de los floats nativos.
 */
final readonly class CalcularConsumoProduccion
{
    public function __construct(
        private RecetaRepositorio $recetas,
        private InsumoLacteoRepositorio $insumos,
    ) {}

    /**
     * @param  list<array{recetaId: string, cantidadUnidades: int}>  $lineas
     * @return list<RequerimientoInsumo> uno por insumo, ya sumado entre todas las líneas que lo usan
     */
    public function ejecutar(array $lineas): array
    {
        /** @var array<string, string> $cantidadPorInsumo insumoId => cantidad acumulada (bcmath) */
        $cantidadPorInsumo = [];

        foreach ($lineas as $linea) {
            $receta = $this->recetas->buscarPorId($linea['recetaId'])
                ?? throw new RegistroNoEncontradoException('la receta', $linea['recetaId']);

            foreach ($receta->ingredientes as $ingrediente) {
                $cantidadLinea = bcmul((string) $ingrediente->cantidad, (string) $linea['cantidadUnidades'], 6);
                $cantidadPorInsumo[$ingrediente->insumoId] = bcadd($cantidadPorInsumo[$ingrediente->insumoId] ?? '0', $cantidadLinea, 6);
            }
        }

        return array_map(function (string $insumoId) use ($cantidadPorInsumo) {
            $insumo = $this->insumos->buscarPorId($insumoId)
                ?? throw new RegistroNoEncontradoException('el insumo', $insumoId);

            return new RequerimientoInsumo(
                insumoId: $insumo->id,
                nombreInsumo: $insumo->nombreInsumo,
                unidadMedida: $insumo->unidadMedida,
                cantidadNecesaria: (float) $cantidadPorInsumo[$insumoId],
                cantidadDisponible: $insumo->cantidadDisponible,
            );
        }, array_keys($cantidadPorInsumo));
    }
}
