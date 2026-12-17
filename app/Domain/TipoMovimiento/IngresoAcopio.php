<?php

declare(strict_types=1);

namespace App\Domain\TipoMovimiento;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): entra cantidad de un
 * insumo de origen ACOPIO (la leche) — nunca por Compras, ver
 * App\Application\InsumosLacteos\RegistrarIngresoDesdeAcopio. A diferencia de IngresoCompra, el
 * precio REEMPLAZA al vigente (no promedio ponderado): el precio de la leche normalmente lo fija
 * PrecioTemporada por temporada, no un ingreso puntual — mismo comportamiento que el Ingreso
 * genérico ya tenía.
 */
final readonly class IngresoAcopio implements TipoMovimiento
{
    public function __construct(
        public float $precioUnitario,
        public ?string $notas = null,
    ) {
        if ($this->precioUnitario <= 0) {
            throw new \InvalidArgumentException('El precio unitario de un ingreso de acopio debe ser mayor a cero');
        }
    }
}
