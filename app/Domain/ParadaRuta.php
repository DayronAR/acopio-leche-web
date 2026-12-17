<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\EstadoParada;

/**
 * Define el orden explícito de visita a los proveedores dentro de una RutaAcopio.
 * Traducido desde `data class ParadaRuta(orden, proveedorId, estadoParada)` de ParadaRuta.kt.
 *
 * En Kotlin no tiene id propio: vive embebida en RutaAcopio.paradas (una lista). Para MySQL
 * relacional necesita ser una fila independiente, así que `id` y `rutaAcopioId` se agregan
 * aquí como detalle técnico de persistencia (mismo tratamiento que Turno en la Parte A): no son
 * una extensión de negocio, son necesarios para que la parada exista como registro propio.
 */
final readonly class ParadaRuta
{
    public function __construct(
        public string $id,
        public string $rutaAcopioId,
        public int $orden,
        public string $proveedorId,
        public EstadoParada $estadoParada = EstadoParada::PENDIENTE,
        /**
         * EXTENSIÓN PROPUESTA (Fase 3): ubicación del proveedor congelada al momento de agregar
         * la parada — nullable porque las paradas creadas antes de la Fase 3 no tienen ninguna
         * asociada (no se les inventa un dato). Toda parada NUEVA la exige (ver GuardarRutaAcopio).
         */
        public ?string $ubicacionProveedorId = null,
    ) {}
}
