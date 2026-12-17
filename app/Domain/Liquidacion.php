<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Liquidación semanal de pago a un proveedor (RF-06/RF-07). Ciclo jueves a miércoles, se paga
 * el viernes. Traducido desde `data class Liquidacion` de Liquidacion.kt.
 *
 * `montoFinal` hoy siempre es igual a `montoBruto` en el móvil (hay un TODO pendiente ahí
 * sobre cómo restar sanciones); se conserva el mismo campo tal cual, sin resolver esa lógica
 * aquí — es un caso de uso futuro, no de esta entidad.
 */
final readonly class Liquidacion
{
    public function __construct(
        public string $id,
        public string $proveedorId,
        /** Jueves que inicia la semana liquidada. */
        public \DateTimeImmutable $semanaInicio,
        public float $litrosAceptados,
        public float $montoBruto,
        public float $montoFinal,
        public bool $tieneSancionPendienteDeMonto,
        /** Viernes siguiente al cierre de semana. */
        public \DateTimeImmutable $fechaPago,
        public bool $generadaAutomaticamente,
    ) {}
}
