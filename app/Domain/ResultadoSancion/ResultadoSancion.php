<?php

declare(strict_types=1);

namespace App\Domain\ResultadoSancion;

/**
 * Decisión de MotorSanciones al evaluar una adulteración detectada (RF-19). Traducido desde
 * el `sealed interface ResultadoSancion` de ResultadoSancion.kt.
 *
 * PHP no garantiza exhaustividad como Kotlin: todo `match` sobre esta interfaz debe agregar
 * siempre `default => throw new \LogicException(...)`.
 */
interface ResultadoSancion {}
