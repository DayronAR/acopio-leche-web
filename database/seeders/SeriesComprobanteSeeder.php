<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Enums\TipoComprobante;
use App\Infrastructure\Persistence\Eloquent\SerieComprobante;
use Illuminate\Database\Seeder;

/**
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): siembra las DOS series
 * fijas de comprobante interno — B001 (BOLETA) y F001 (FACTURA) — con correlativo_actual=0.
 *
 * Idempotente (firstOrCreate por tipo_comprobante) y corre siempre en DatabaseSeeder: no son
 * datos de ejemplo, son las dos únicas series del punto de venta.
 */
class SeriesComprobanteSeeder extends Seeder
{
    public function run(): void
    {
        foreach (TipoComprobante::cases() as $tipo) {
            SerieComprobante::firstOrCreate(
                ['tipo_comprobante' => $tipo->value],
                ['serie' => $tipo->serie(), 'correlativo_actual' => 0],
            );
        }
    }
}
