<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

/**
 * Los únicos 2 tipos de vehículo reales usados por los acopiadores del distrito de Huata.
 * Acopiador::vehiculo debe usar siempre uno de estos valores; no se deben inventar otros.
 *
 * Traducido desde Vehiculo.kt (mismo tratamiento que Sector: constantes de texto, no enum).
 */
final class Vehiculo
{
    public const string TURBON = 'Turbón';
    public const string MOTOCARGA = 'Motocarga';

    /** @var list<string> */
    public const array TODOS = [
        self::TURBON,
        self::MOTOCARGA,
    ];

    public static function esValido(string $valor): bool
    {
        return in_array($valor, self::TODOS, strict: true);
    }

    private function __construct() {}
}
