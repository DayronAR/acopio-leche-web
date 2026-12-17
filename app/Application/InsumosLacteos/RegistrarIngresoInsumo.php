<?php

declare(strict_types=1);

namespace App\Application\InsumosLacteos;

use App\Domain\Exceptions\InsumoInactivoException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\InsumoLacteo;
use App\Domain\MovimientoInsumo;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Domain\Repositories\MovimientoInsumoRepositorio;
use App\Domain\TipoMovimiento\Ingreso;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Registra una compra de insumo (RF, control de inventario): suma la cantidad al stock y
 * reemplaza el precio vigente del insumo por el de esta compra (decisión de alcance: precio
 * único, no por lote — el costo histórico de lo ya producido no se ve afectado, porque esas
 * producciones guardan su propia copia del costo).
 *
 * El insumo y el movimiento son agregados independientes con repositorios propios (a
 * diferencia de RutaAcopio/ParadaRuta, que comparten un solo repositorio): la transacción que
 * los mantiene atómicos vive aquí, no en Infrastructure.
 *
 * Un insumo dado de baja no admite ingresos manuales nuevos (hay que reactivarlo primero). Esto
 * NO aplica a la Reversión que genera AnularProduccionDerivado: esa reconstruye el stock
 * directamente con InsumoLacteoRepositorio/MovimientoInsumoRepositorio, sin pasar por este caso
 * de uso, así que anular una producción sigue funcionando aunque el insumo se haya dado de baja
 * después de producir.
 */
final readonly class RegistrarIngresoInsumo
{
    public function __construct(
        private InsumoLacteoRepositorio $insumos,
        private MovimientoInsumoRepositorio $movimientos,
    ) {}

    public function ejecutar(
        string $insumoId,
        float $cantidad,
        float $precioUnitario,
        \DateTimeImmutable $fecha,
        ?string $notas = null,
    ): InsumoLacteo {
        $actual = $this->insumos->buscarPorId($insumoId);

        if ($actual === null) {
            throw new RegistroNoEncontradoException('el insumo', $insumoId);
        }

        if (! $actual->activo) {
            throw new InsumoInactivoException([$actual->nombreInsumo]);
        }

        $insumo = new InsumoLacteo(
            id: $actual->id,
            nombreInsumo: $actual->nombreInsumo,
            cantidadDisponible: $actual->cantidadDisponible + $cantidad,
            unidadMedida: $actual->unidadMedida,
            precioPorUnidad: $precioUnitario,
            stockMinimo: $actual->stockMinimo,
            activo: $actual->activo,
            fechaIngreso: $actual->fechaIngreso,
            origenIngreso: $actual->origenIngreso,
        );

        DB::transaction(function () use ($insumo, $cantidad, $precioUnitario, $fecha, $notas) {
            $this->insumos->guardar($insumo);

            $this->movimientos->guardar(new MovimientoInsumo(
                id: (string) Str::uuid(),
                insumoId: $insumo->id,
                cantidad: $cantidad,
                tipo: new Ingreso(precioUnitario: $precioUnitario, notas: $notas),
                fecha: $fecha,
            ));
        });

        return $insumo;
    }
}
