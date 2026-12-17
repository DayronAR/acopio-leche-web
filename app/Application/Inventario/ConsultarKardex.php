<?php

declare(strict_types=1);

namespace App\Application\Inventario;

use App\Domain\Kardex\KardexValorizado;
use App\Domain\Repositories\MovimientosKardexRepositorio;

/**
 * Kardex valorizado (costo promedio ponderado) de un insumo o de un producto de venta, para un
 * rango de fechas. Si no se conoce ningún costo todavía, se parte del precio registrado del
 * insumo o del costo de la última producción del producto.
 */
final readonly class ConsultarKardex
{
    public function __construct(private MovimientosKardexRepositorio $movimientos) {}

    public function deInsumo(string $insumoId, ?\DateTimeImmutable $desde, ?\DateTimeImmutable $hasta, float $precioRegistrado): KardexValorizado
    {
        return new KardexValorizado($this->movimientos->deInsumo($insumoId), $desde, $this->finDelDia($hasta), $precioRegistrado);
    }

    public function deProducto(string $productoVentaId, ?\DateTimeImmutable $desde, ?\DateTimeImmutable $hasta): KardexValorizado
    {
        $movimientos = $this->movimientos->deProducto($productoVentaId);
        $conCosto = array_values(array_filter($movimientos, fn ($m) => $m->costoUnitario !== null));
        $referencia = $conCosto === [] ? 0.0 : end($conCosto)->costoUnitario;

        return new KardexValorizado($movimientos, $desde, $this->finDelDia($hasta), $referencia);
    }

    private function finDelDia(?\DateTimeImmutable $hasta): ?\DateTimeImmutable
    {
        return $hasta?->setTime(23, 59, 59);
    }
}
