<?php

declare(strict_types=1);

namespace App\Domain\ResultadoLogin;

/**
 * Resultado de un intento de inicio de sesión (RF-01). Traducido desde el
 * `sealed interface ResultadoLogin` de ResultadoLogin.kt.
 *
 * CredencialesInvalidas cubre tanto usuario/contraseña incorrectos como cualquier otro caso de
 * no-coincidencia: no se distingue a propósito, para no revelar a un atacante cuál de los
 * campos falló.
 *
 * Nota de traducción: en Kotlin, `Exitoso` lleva una `SesionActiva` (un concepto propio del
 * estado en memoria de la app móvil). Esta web no tiene ese concepto — la sesión la maneja el
 * propio mecanismo de sesión de Laravel — así que `Exitoso` aquí lleva directamente el
 * `Usuario` autenticado.
 */
interface ResultadoLogin {}
