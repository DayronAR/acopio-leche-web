<?php

declare(strict_types=1);

namespace App\Domain\ResultadoAnalisis;

/**
 * Resultado del análisis fisicoquímico de un lote de leche. Jerarquía cerrada porque cada
 * desenlace exige datos distintos. Traducido desde el `sealed interface ResultadoAnalisis` de
 * ResultadoAnalisis.kt.
 *
 * PHP no garantiza exhaustividad como Kotlin: todo `match` sobre esta interfaz debe agregar
 * siempre `default => throw new \LogicException(...)`.
 */
interface ResultadoAnalisis {}
