<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

/**
 * Los únicos 4 sectores reales del distrito de Huata validados con la Municipalidad.
 * Proveedor::sector debe usar siempre uno de estos valores; no se deben inventar otros.
 *
 * Traducido desde Sector.kt: allí es un `object` con `const val` (no un `enum class`) porque
 * Acopiador.sectoresAsignados ya está tipado como List<String> en el encargo confirmado. Se
 * mantiene la misma decisión aquí: constantes de texto, no un enum PHP.
 */
final class Sector
{
    public const string NORTE = 'Sector Norte';
    public const string SUR = 'Sector Sur';
    public const string ESTE = 'Sector Este';
    public const string OESTE = 'Sector Oeste';

    /** @var list<string> */
    public const array TODOS = [
        self::NORTE,
        self::SUR,
        self::ESTE,
        self::OESTE,
    ];

    public static function esValido(string $valor): bool
    {
        return in_array($valor, self::TODOS, strict: true);
    }

    private function __construct() {}
}
