<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Códigos que el sistema genera solo, para que nadie tenga que inventarlos: el lote de una
 * producción (L-AAMMDD-NN) y el número interno de una compra sin comprobante del proveedor
 * (C-AAMMDD-NN). NN es el siguiente libre de ese día.
 */
final class Correlativos
{
    public static function loteDeProduccion(\DateTimeInterface $fecha): string
    {
        return self::siguiente('producciones_derivado', 'codigo_lote', 'L', $fecha);
    }

    public static function compraInterna(\DateTimeInterface $fecha): string
    {
        return self::siguiente('compras', 'numero_comprobante', 'C', $fecha);
    }

    private static function siguiente(string $tabla, string $columna, string $prefijo, \DateTimeInterface $fecha): string
    {
        $base = $prefijo.'-'.$fecha->format('ymd').'-';
        $usados = DB::table($tabla)->where($columna, 'like', $base.'%')->pluck($columna)
            ->map(fn (string $codigo) => (int) substr($codigo, strlen($base)))
            ->all();
        $n = $usados === [] ? 1 : max($usados) + 1;

        return $base.str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    }
}
