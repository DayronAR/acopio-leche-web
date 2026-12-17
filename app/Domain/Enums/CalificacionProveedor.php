<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * EXTENSIÓN PROPUESTA — pendiente de validar con el interesado, no confirmado en la Matriz
 * de Requerimientos. Calificación histórica acumulada de un proveedor (no el resultado de una
 * entrega puntual). A = calidad consistentemente dentro de norma, B = calidad con
 * observaciones recurrentes, C = historial con rechazos o adulteraciones detectadas.
 * Traducido desde CalificacionProveedor.kt.
 */
enum CalificacionProveedor: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
}
