<?php

declare(strict_types=1);

namespace App\Domain\EstadoEntrega;

/**
 * Ciclo de vida de una Entrega, desde que el acopiador la registra hasta que se liquida al
 * proveedor. Jerarquía cerrada porque cada transición exige datos distintos.
 * Traducido desde el `sealed interface EstadoEntrega` de EstadoEntrega.kt.
 *
 * PHP no garantiza exhaustividad como Kotlin: todo `match` sobre esta interfaz debe agregar
 * siempre `default => throw new \LogicException(...)`.
 */
interface EstadoEntrega {}
