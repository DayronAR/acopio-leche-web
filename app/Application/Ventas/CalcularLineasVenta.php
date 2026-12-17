<?php

declare(strict_types=1);

namespace App\Application\Ventas;

use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Domain\ValueObjects\LineaVentaCalculada;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): resuelve precio aplicado,
 * subtotal y stock disponible de cada línea de una venta ANTES de confirmarla. La pantalla de
 * Ventas la usa para la vista previa (sin efectos) y RegistrarVenta la reutiliza para decidir si
 * bloquea — una sola fórmula, no dos que puedan divergir (mismo criterio que
 * CalcularConsumoProduccion).
 *
 * El subtotal se calcula con bcmath (cantidad siempre entera × precio con 2 decimales), nunca con
 * el operador `*` de float, redondeado una sola vez a 2 decimales — mismo criterio que
 * RegistrarProduccionDerivado con el costo.
 *
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): también resuelve
 * tipoAfectacionIgv/tasaIgv de cada línea con la tasa VIGENTE (config('comprobantes.tasa_igv')) —
 * RegistrarVenta los congela tal cual en VentaLinea, así un cambio posterior de la tasa nunca
 * altera un comprobante ya emitido.
 *
 * CORRECCIÓN (encontrada durante el test de flujo completo, ver tests/Feature/FlujoVentaQuesoTest):
 * si `$lineas` trae el mismo productoVentaId repetido, las cantidades se SUMAN antes de calcular
 * precio, subtotal y disponibilidad — nunca se evalúan por separado. Evaluarlas por separado era
 * el bug: dos líneas de 1 y 2 contra un stock de 2 "alcanzaban" cada una individualmente (1≤2 y
 * 2≤2), así que el bloqueo previo nunca disparaba y el error real aparecía recién dentro de la
 * transacción, con un tipo y un detalle equivocados. Sumar antes de todo también es lo correcto
 * para el precio: la cantidad que decide si aplica unitario o mayorista es la cantidad TOTAL de
 * ese producto en la venta, no la de una línea suelta.
 */
final readonly class CalcularLineasVenta
{
    public function __construct(
        private ProductoVentaRepositorio $productos,
    ) {}

    /**
     * @param  list<array{productoVentaId: string, cantidad: int}>  $lineas
     * @return list<LineaVentaCalculada>
     */
    public function ejecutar(array $lineas): array
    {
        $cantidadPorProducto = [];

        foreach ($lineas as $linea) {
            $cantidadPorProducto[$linea['productoVentaId']] = ($cantidadPorProducto[$linea['productoVentaId']] ?? 0) + $linea['cantidad'];
        }

        return array_map(function (string $productoVentaId) use ($cantidadPorProducto) {
            $cantidad = $cantidadPorProducto[$productoVentaId];

            $producto = $this->productos->buscarPorId($productoVentaId)
                ?? throw new RegistroNoEncontradoException('el producto de venta', $productoVentaId);

            $precioAplicado = $producto->precioParaCantidad($cantidad);
            $subtotal = round((float) bcmul((string) $cantidad, (string) $precioAplicado->precio, 8), 2);

            return new LineaVentaCalculada(
                productoVentaId: $producto->id,
                nombreProducto: $producto->nombre,
                cantidad: $cantidad,
                precioAplicado: $precioAplicado->precio,
                tipoPrecio: $precioAplicado->tipo,
                subtotal: $subtotal,
                cantidadDisponible: $producto->stockPropio,
                tipoAfectacionIgv: $producto->tipoAfectacionIgv,
                tasaIgv: $producto->tipoAfectacionIgv->porcentaje((float) config('comprobantes.tasa_igv')),
            );
        }, array_keys($cantidadPorProducto));
    }
}
