<?php

declare(strict_types=1);

namespace App\Domain\Services;

/**
 * Ciclo semanal confirmado: la semana va de jueves a miércoles, se paga cada viernes.
 * Traducido desde CicloSemanal.kt.
 */
final class CicloSemanal
{
    /** Jueves que inicia la semana (jueves a miércoles) a la que pertenece $fecha. */
    public static function inicioDeSemana(\DateTimeImmutable $fecha): \DateTimeImmutable
    {
        // ISO-8601: lunes=1 ... domingo=7. Jueves=4.
        $diasDesdeJueves = ((int) $fecha->format('N') - 4 + 7) % 7;

        return $fecha->modify("-{$diasDesdeJueves} days")->setTime(0, 0);
    }

    /** Viernes siguiente al cierre de la semana que empieza en $semanaInicio (jueves + 8 días). */
    public static function fechaDePago(\DateTimeImmutable $semanaInicio): \DateTimeImmutable
    {
        return $semanaInicio->modify('+8 days');
    }
}
