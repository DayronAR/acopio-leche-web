<?php

declare(strict_types=1);

namespace App\Domain\TipoMovimiento;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): compensa el stock que
 * descontó una Venta directa de insumo (origen=INSUMO) cuando esa venta se anula
 * (ver App\Application\Ventas\AnularVenta). Deliberadamente distinta de Ingreso: no es una
 * compra, así que NO actualiza InsumoLacteo::precioPorUnidad — solo repone la cantidad. Nunca
 * reemplaza ni borra el Venta original: ambos quedan en el historial.
 */
final readonly class ReversionVenta implements TipoMovimiento
{
    public function __construct(
        public string $ventaId,
    ) {}
}
