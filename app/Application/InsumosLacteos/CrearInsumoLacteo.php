<?php

declare(strict_types=1);

namespace App\Application\InsumosLacteos;

use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Enums\UnidadMedida;
use App\Domain\InsumoLacteo;
use Illuminate\Support\Facades\DB;

/**
 * Alta de un insumo nuevo con su cantidad inicial (RF: no perder trazabilidad del stock con el
 * que arrancó). Reutiliza GuardarInsumoLacteo para el catálogo (nombre/unidad/precio/mínimo,
 * siempre con cantidadDisponible en 0) y, si hay cantidad inicial, RegistrarIngresoInsumo para
 * dejar esa cantidad como un movimiento de INGRESO explicado — nunca se asigna cantidadDisponible
 * a mano (ver App\Domain\InsumoLacteo). Cantidad inicial 0 es válida (insumo dado de alta antes
 * de que llegue la primera compra); negativa no.
 *
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): `origenIngreso` se fija
 * aquí, al crear, y ya no se puede cambiar — decide si el insumo se repone por Compras o por
 * RegistrarIngresoDesdeAcopio. El ingreso inicial usa el mismo mecanismo sin importar el origen.
 */
final readonly class CrearInsumoLacteo
{
    public function __construct(
        private GuardarInsumoLacteo $guardarInsumo,
        private RegistrarIngresoInsumo $registrarIngreso,
    ) {}

    public function ejecutar(
        string $nombreInsumo,
        UnidadMedida $unidadMedida,
        float $precioPorUnidad,
        float $stockMinimo,
        float $cantidadInicial,
        OrigenIngresoInsumo $origenIngreso = OrigenIngresoInsumo::COMPRA,
    ): InsumoLacteo {
        if ($cantidadInicial < 0) {
            throw new \InvalidArgumentException('La cantidad inicial de un insumo no puede ser negativa');
        }

        return DB::transaction(function () use ($nombreInsumo, $unidadMedida, $precioPorUnidad, $stockMinimo, $cantidadInicial, $origenIngreso) {
            $insumo = $this->guardarInsumo->ejecutar(
                id: null,
                nombreInsumo: $nombreInsumo,
                unidadMedida: $unidadMedida,
                precioPorUnidad: $precioPorUnidad,
                stockMinimo: $stockMinimo,
                origenIngreso: $origenIngreso,
            );

            if ($cantidadInicial > 0) {
                $insumo = $this->registrarIngreso->ejecutar(
                    insumoId: $insumo->id,
                    cantidad: $cantidadInicial,
                    precioUnitario: $precioPorUnidad,
                    fecha: new \DateTimeImmutable,
                    notas: 'Stock inicial al dar de alta el insumo.',
                );
            }

            return $insumo;
        });
    }
}
