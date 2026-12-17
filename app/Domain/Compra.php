<?php

declare(strict_types=1);

namespace App\Domain;

/**
 * Compra de insumos — nunca se borra (baja lógica, ver `anulada`, mismo patrón que Venta/
 * ProduccionDerivado): anular repone el stock con movimientos de reversión y recalcula el costo
 * promedio de cada insumo afectado, pero conserva esta fila y sus líneas intactas.
 */
final readonly class Compra
{
    /** @param list<LineaCompra> $lineas */
    public function __construct(
        public string $id,
        public \DateTimeImmutable $fecha,
        public string $numeroComprobante,
        public array $lineas,
        public bool $anulada,
        public string $usuarioId,
        public ?string $motivoAnulacion,
        public ?string $usuarioAnulacionId,
        public ?\DateTimeImmutable $fechaAnulacion,
    ) {
        if ($this->lineas === []) {
            throw new \InvalidArgumentException('Una compra debe tener al menos una línea');
        }

        if (trim($this->numeroComprobante) === '') {
            throw new \InvalidArgumentException('El número de comprobante de una compra no puede estar vacío');
        }

        if (trim($this->usuarioId) === '') {
            throw new \InvalidArgumentException('El usuario que registra una compra no puede estar vacío');
        }

        $this->validarAnulacion();
    }

    /** Nueva instancia marcada como anulada. El resto queda intacto. */
    public function conAnulacion(string $motivo, string $usuarioAnulacionId, \DateTimeImmutable $fecha): self
    {
        return new self(
            id: $this->id,
            fecha: $this->fecha,
            numeroComprobante: $this->numeroComprobante,
            lineas: $this->lineas,
            anulada: true,
            usuarioId: $this->usuarioId,
            motivoAnulacion: $motivo,
            usuarioAnulacionId: $usuarioAnulacionId,
            fechaAnulacion: $fecha,
        );
    }

    private function validarAnulacion(): void
    {
        if ($this->anulada) {
            if ($this->motivoAnulacion === null || trim($this->motivoAnulacion) === '') {
                throw new \InvalidArgumentException('El motivo de anulación de una compra es obligatorio');
            }

            if ($this->usuarioAnulacionId === null || trim($this->usuarioAnulacionId) === '') {
                throw new \InvalidArgumentException('El usuario que anula una compra no puede estar vacío');
            }

            if ($this->fechaAnulacion === null) {
                throw new \InvalidArgumentException('La fecha de anulación de una compra es obligatoria');
            }

            return;
        }

        if ($this->motivoAnulacion !== null || $this->usuarioAnulacionId !== null || $this->fechaAnulacion !== null) {
            throw new \InvalidArgumentException('Una compra no anulada no puede tener datos de anulación');
        }
    }
}
