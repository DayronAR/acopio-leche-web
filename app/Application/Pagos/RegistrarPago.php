<?php

declare(strict_types=1);

namespace App\Application\Pagos;

use App\Domain\PagoEntrega;
use App\Domain\Repositories\PagoRepositorio;
use Illuminate\Support\Str;

/** Panel de ENCARGADO_PAGOS: registra la entrega presencial del pago (efectivo o depósito). */
final readonly class RegistrarPago
{
    public function __construct(
        private PagoRepositorio $pagos,
    ) {}

    public function ejecutar(
        string $liquidacionId,
        string $proveedorId,
        float $monto,
        string $encargadoId,
        \DateTimeImmutable $fechaHora,
        string $metodoPago = 'EFECTIVO',
        string $notas = '',
        // Id fijado por la app (PUT /api/v1/sync/pagos/{id}): reenviar no duplica el pago.
        ?string $id = null,
    ): PagoEntrega {
        $pago = new PagoEntrega(
            id: $id ?? (string) Str::uuid(),
            liquidacionId: $liquidacionId,
            proveedorId: $proveedorId,
            monto: $monto,
            fechaHora: $fechaHora,
            encargadoId: $encargadoId,
            metodoPago: $metodoPago,
            notas: $notas,
        );

        $this->pagos->guardar($pago);

        return $pago;
    }
}
