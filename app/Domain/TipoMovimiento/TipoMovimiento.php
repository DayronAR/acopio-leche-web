<?php

declare(strict_types=1);

namespace App\Domain\TipoMovimiento;

/**
 * Qué originó un movimiento de stock de un insumo (control de inventario, Fase 5 ampliada).
 * Jerarquía cerrada porque cada tipo exige datos distintos — mismo tratamiento que
 * App\Domain\EstadoEntrega\EstadoEntrega.
 *
 * PHP no garantiza exhaustividad: todo `match` sobre esta interfaz debe agregar siempre
 * `default => throw new \LogicException(...)`.
 */
interface TipoMovimiento {}
