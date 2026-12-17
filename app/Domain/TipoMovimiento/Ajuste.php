<?php

declare(strict_types=1);

namespace App\Domain\TipoMovimiento;

use App\Domain\Enums\TipoAjusteInventario;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): corrección manual del
 * stock de un insumo fuera de compras/consumos/ventas normales (merma, vencimiento, conteo
 * físico). El motivo es SIEMPRE obligatorio, sin importar el tipo. No cambia
 * InsumoLacteo::precioPorUnidad (no es una compra ni una venta).
 *
 * MovimientoInsumo::$cantidad es SIEMPRE positiva (invariante del dominio) y no alcanza para
 * decir si este ajuste sumó o restó stock (a diferencia de Ingreso/Consumo, donde el TIPO ya
 * implica la dirección) — por eso `esIncremento` vive aquí, en el tipo, no en el movimiento.
 */
final readonly class Ajuste implements TipoMovimiento
{
    public function __construct(
        public TipoAjusteInventario $tipoAjuste,
        public bool $esIncremento,
        public string $motivo,
        public string $usuarioId,
    ) {
        if (trim($this->motivo) === '') {
            throw new \InvalidArgumentException('El motivo de un ajuste de inventario no puede estar vacío');
        }

        if (trim($this->usuarioId) === '') {
            throw new \InvalidArgumentException('El usuario de un ajuste de inventario no puede estar vacío');
        }
    }
}
