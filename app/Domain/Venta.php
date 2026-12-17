<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\TipoComprobante;
use App\Domain\Enums\TipoDocumentoCliente;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): venta de uno o más
 * ProductoVenta a un cliente. Nunca se borra (baja lógica, ver `anulada` — mismo patrón que
 * ProduccionDerivado): anular repone el stock con movimientos de reversión pero conserva esta
 * fila y sus líneas intactas.
 *
 * `UMBRAL_CLIENTE_VARIOS` (S/ 700): monto bajo el cual una boleta no exige identificar al
 * cliente (regla de SUNAT para boletas de venta) — VALOR A CONFIRMAR CON EL INTERESADO, no se
 * pudo verificar la vigencia exacta de esta cifra al momento de implementar.
 *
 * Cliente embebido acá (sin tabla `clientes` aparte): no hay pantalla de catálogo de clientes
 * pedida, y este negocio no repite cliente con frecuencia suficiente para justificarla.
 *
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): `tipoComprobante`/
 * `serie`/`correlativo` identifican el comprobante interno emitido — asignados UNA sola vez al
 * registrar la venta (ver App\Application\Ventas\RegistrarVenta), nunca reasignados. `tipo` es
 * derivado del documento del cliente, no una elección libre: se valida en `validarComprobante()`
 * para que nunca puedan quedar desincronizados. `serie`/`correlativo` los reserva
 * App\Domain\Repositories\SerieComprobanteRepositorio dentro de la misma transacción que guarda
 * la venta — si la venta falla, el número no se consume (sin saltos).
 */
final readonly class Venta
{
    public const float UMBRAL_CLIENTE_VARIOS = 700.0;

    /** @param list<VentaLinea> $lineas */
    public function __construct(
        public string $id,
        public \DateTimeImmutable $fecha,
        public ?TipoDocumentoCliente $tipoDocumentoCliente,
        public ?string $numeroDocumentoCliente,
        public ?string $nombreCliente,
        public ?string $direccionCliente,
        public array $lineas,
        public float $total,
        public bool $anulada,
        public string $usuarioId,
        public ?string $motivoAnulacion,
        public ?string $usuarioAnulacionId,
        public ?\DateTimeImmutable $fechaAnulacion,
        public TipoComprobante $tipoComprobante,
        public string $serie,
        public int $correlativo,
    ) {
        if ($this->lineas === []) {
            throw new \InvalidArgumentException('Una venta debe tener al menos una línea');
        }

        if ($this->total <= 0) {
            throw new \InvalidArgumentException('El total de una venta debe ser mayor a cero');
        }

        if (trim($this->usuarioId) === '') {
            throw new \InvalidArgumentException('El usuario que registra una venta no puede estar vacío');
        }

        $this->validarCliente();
        $this->validarAnulacion();
        $this->validarComprobante();
    }

    /** Nueva instancia marcada como anulada. El resto queda intacto. */
    public function conAnulacion(string $motivo, string $usuarioAnulacionId, \DateTimeImmutable $fecha): self
    {
        return new self(
            id: $this->id,
            fecha: $this->fecha,
            tipoDocumentoCliente: $this->tipoDocumentoCliente,
            numeroDocumentoCliente: $this->numeroDocumentoCliente,
            nombreCliente: $this->nombreCliente,
            direccionCliente: $this->direccionCliente,
            lineas: $this->lineas,
            total: $this->total,
            anulada: true,
            usuarioId: $this->usuarioId,
            motivoAnulacion: $motivo,
            usuarioAnulacionId: $usuarioAnulacionId,
            fechaAnulacion: $fecha,
            tipoComprobante: $this->tipoComprobante,
            serie: $this->serie,
            correlativo: $this->correlativo,
        );
    }

    private function validarCliente(): void
    {
        if ($this->tipoDocumentoCliente === null) {
            if ($this->numeroDocumentoCliente !== null || $this->nombreCliente !== null || $this->direccionCliente !== null) {
                throw new \InvalidArgumentException('Un cliente "varios" no puede tener número, nombre ni dirección');
            }

            if ($this->total >= self::UMBRAL_CLIENTE_VARIOS) {
                throw new \InvalidArgumentException(
                    'No se puede vender a "cliente varios" por S/ '.number_format($this->total, 2).
                    ': se exige identificar al cliente a partir de S/ '.number_format(self::UMBRAL_CLIENTE_VARIOS, 2).'.'
                );
            }

            return;
        }

        if ($this->numeroDocumentoCliente === null || ! ctype_digit($this->numeroDocumentoCliente)
            || strlen($this->numeroDocumentoCliente) !== $this->tipoDocumentoCliente->longitudNumero()) {
            throw new \InvalidArgumentException(
                "El número de {$this->tipoDocumentoCliente->etiqueta()} debe tener exactamente {$this->tipoDocumentoCliente->longitudNumero()} dígitos"
            );
        }

        if ($this->nombreCliente === null || trim($this->nombreCliente) === '') {
            throw new \InvalidArgumentException('El nombre o razón social del cliente no puede estar vacío');
        }
    }

    private function validarAnulacion(): void
    {
        if ($this->anulada) {
            if ($this->motivoAnulacion === null || trim($this->motivoAnulacion) === '') {
                throw new \InvalidArgumentException('El motivo de anulación de una venta es obligatorio');
            }

            if ($this->usuarioAnulacionId === null || trim($this->usuarioAnulacionId) === '') {
                throw new \InvalidArgumentException('El usuario que anula una venta no puede estar vacío');
            }

            if ($this->fechaAnulacion === null) {
                throw new \InvalidArgumentException('La fecha de anulación de una venta es obligatoria');
            }

            return;
        }

        if ($this->motivoAnulacion !== null || $this->usuarioAnulacionId !== null || $this->fechaAnulacion !== null) {
            throw new \InvalidArgumentException('Una venta no anulada no puede tener datos de anulación');
        }
    }

    private function validarComprobante(): void
    {
        $tipoEsperado = $this->tipoDocumentoCliente === TipoDocumentoCliente::RUC
            ? TipoComprobante::FACTURA
            : TipoComprobante::BOLETA;

        if ($this->tipoComprobante !== $tipoEsperado) {
            throw new \InvalidArgumentException(
                "Una venta con {$this->tipoDocumentoCliente?->etiqueta()} debe emitir {$tipoEsperado->etiqueta()}, no {$this->tipoComprobante->etiqueta()}"
            );
        }

        if ($this->serie !== $this->tipoComprobante->serie()) {
            throw new \InvalidArgumentException(
                "La serie de un comprobante {$this->tipoComprobante->etiqueta()} debe ser «{$this->tipoComprobante->serie()}», no «{$this->serie}»"
            );
        }

        if ($this->correlativo <= 0) {
            throw new \InvalidArgumentException('El correlativo de un comprobante debe ser mayor a cero');
        }
    }
}
