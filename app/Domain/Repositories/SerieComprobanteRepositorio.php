<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Enums\TipoComprobante;

/**
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): asigna el siguiente
 * correlativo de la serie fija de un TipoComprobante (ver App\Domain\Enums\TipoComprobante).
 *
 * `reservarSiguienteCorrelativo` DEBE llamarse dentro de la transacción que guarda la Venta (ver
 * App\Application\Ventas\RegistrarVenta): si esa transacción falla y se revierte, el correlativo
 * reservado se revierte con ella (no se consume número, sin saltos). El correlativo nunca se
 * libera ni se reutiliza, ni siquiera al anular una venta.
 */
interface SerieComprobanteRepositorio
{
    /** @return array{serie: string, correlativo: int} */
    public function reservarSiguienteCorrelativo(TipoComprobante $tipo): array;
}
