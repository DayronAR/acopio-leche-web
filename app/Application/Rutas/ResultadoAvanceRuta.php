<?php

declare(strict_types=1);

namespace App\Application\Rutas;

use App\Domain\RutaAcopio;

/**
 * Resultado de RegistrarAvanceRuta: la ruta tal como quedó y los proveedores que la app mandó
 * pero que ya no son parada de esa ruta (el administrador los quitó o movió mientras el
 * acopiador estaba en campo) — se ignoran sin fallar.
 */
final readonly class ResultadoAvanceRuta
{
    /** @param list<string> $proveedoresIgnorados */
    public function __construct(
        public RutaAcopio $ruta,
        public array $proveedoresIgnorados,
    ) {}
}
