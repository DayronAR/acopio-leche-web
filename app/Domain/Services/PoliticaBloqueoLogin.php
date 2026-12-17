<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\EstadoBloqueoCuenta\Bloqueado;
use App\Domain\EstadoBloqueoCuenta\EstadoBloqueoCuenta;
use App\Domain\EstadoBloqueoCuenta\Habilitado;
use App\Domain\Usuario;

/**
 * RF-01: al tercer intento fallido consecutivo, la cuenta se bloquea exactamente 10 minutos.
 * El contador es por cuenta (Usuario::intentosFallidos), no por dispositivo/IP.
 */
final class PoliticaBloqueoLogin
{
    private const int INTENTOS_MAXIMOS = 3;

    private const int MINUTOS_BLOQUEO = 10;

    public static function evaluar(Usuario $usuario, \DateTimeImmutable $ahora): EstadoBloqueoCuenta
    {
        if ($usuario->intentosFallidos < self::INTENTOS_MAXIMOS || $usuario->ultimoIntentoFallidoEn === null) {
            return new Habilitado();
        }

        $seDesbloqueaEn = $usuario->ultimoIntentoFallidoEn->modify('+'.self::MINUTOS_BLOQUEO.' minutes');

        if ($ahora >= $seDesbloqueaEn) {
            return new Habilitado();
        }

        $minutosRestantes = (int) ceil(($seDesbloqueaEn->getTimestamp() - $ahora->getTimestamp()) / 60);

        return new Bloqueado(max(1, $minutosRestantes));
    }
}
