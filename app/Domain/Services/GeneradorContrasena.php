<?php

declare(strict_types=1);

namespace App\Domain\Services;

/**
 * Genera la contraseña inicial/temporal que el administrador entrega en mano a un proveedor,
 * acopiador u otro usuario al crear su cuenta o restablecer su acceso (nunca se elige a mano,
 * nunca se reutiliza: RNF-02, "nunca en texto plano" empieza por no dejar que alguien escriba
 * "123456").
 *
 * Evita los caracteres ambiguos al transcribir a mano (0/O, 1/l/I) porque se entrega impresa o
 * dictada en campo, no copiada y pegada.
 */
final class GeneradorContrasena
{
    private const string ALFABETO = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';

    private const int LONGITUD = 10;

    public function generar(): string
    {
        $maximo = strlen(self::ALFABETO) - 1;
        $contrasena = '';

        for ($i = 0; $i < self::LONGITUD; $i++) {
            $contrasena .= self::ALFABETO[random_int(0, $maximo)];
        }

        return $contrasena;
    }
}
