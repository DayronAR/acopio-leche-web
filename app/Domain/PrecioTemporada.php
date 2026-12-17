<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Traducido desde `data class PrecioTemporada` de PrecioTemporada.kt.
 *
 * El precio por litro varía por temporada. El pago de una entrega debe usar el precio vigente
 * EN LA FECHA DE ESA ENTREGA, no el actual. Si una fecha no tiene tarifa vigente, debe fallar
 * de forma visible (decisión confirmada del proyecto: sin fallback a un precio por defecto,
 * sin fallar en silencio) — esa búsqueda es responsabilidad de un caso de uso, no de esta
 * entidad.
 *
 * actualizadoPor no existe en Kotlin (allá no hay pantalla para editar esto): se agrega en la
 * Fase 6 porque la auditoría exige saber quién cambió un precio.
 */
final readonly class PrecioTemporada
{
    public function __construct(
        public string $id,
        public string $nombreTemporada,
        public \DateTimeImmutable $fechaInicio,
        public \DateTimeImmutable $fechaFin,
        public float $precioPorLitro,
        public ?string $actualizadoPor = null,
    ) {}
}
