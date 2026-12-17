<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\EstadoProductoVenta;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\TipoPrecioVenta;
use App\Domain\Enums\UnidadMedida;
use App\Domain\Exceptions\ProductoVentaNoConfiguradoException;
use App\Domain\ValueObjects\PrecioAplicado;

/**
 * Un producto que se vende, con su precio y su stock. Simplificación pedida por el usuario: todo
 * producto de venta sale de una receta (1 a 1, `recetaId` único y obligatorio) — ya no existe la
 * opción de vincularlo directo a un insumo. Nace y se actualiza siempre desde
 * GuardarProductoVenta, llamado desde la Ficha técnica de la receta (App\Livewire\Recetas\Ficha)
 * al guardar su precio; nunca se crea a mano desde una pantalla propia.
 *
 * `stockPropio` sube con cada producción (RegistrarProduccionDerivado) y baja con cada venta o
 * anulación — mismo mecanismo de antes, ahora siempre presente (ya no hay origen=INSUMO que lo
 * reemplace por el stock de un insumo vinculado).
 */
final readonly class ProductoVenta
{
    public function __construct(
        public string $id,
        public string $nombre,
        public UnidadMedida $unidadMedida,
        public EstadoProductoVenta $estado,
        public string $recetaId,
        public int $stockPropio,
        public ?float $precioUnitario,
        public ?float $precioMayorista,
        public ?int $cantidadMinimaMayorista,
        public ?TipoAfectacionIgv $tipoAfectacionIgv,
    ) {
        if (trim($this->nombre) === '') {
            throw new \InvalidArgumentException('El nombre de un producto de venta no puede estar vacío');
        }

        if ($this->stockPropio < 0) {
            throw new \InvalidArgumentException("El stock de «{$this->nombre}» no puede ser negativo");
        }

        if ($this->estado === EstadoProductoVenta::CONFIGURADO) {
            $this->validarConfiguracionCompleta();
        }
    }

    public function esVendible(): bool
    {
        return $this->estado === EstadoProductoVenta::CONFIGURADO;
    }

    public function precioParaCantidad(int $cantidad): PrecioAplicado
    {
        if (! $this->esVendible()) {
            throw new ProductoVentaNoConfiguradoException($this->nombre);
        }

        if ($cantidad >= $this->cantidadMinimaMayorista) {
            return new PrecioAplicado($this->precioMayorista, TipoPrecioVenta::MAYORISTA);
        }

        return new PrecioAplicado($this->precioUnitario, TipoPrecioVenta::UNITARIO);
    }

    /** Nueva instancia con el stock propio reemplazado. */
    public function conStockPropio(int $nuevoStock): self
    {
        return new self(
            id: $this->id,
            nombre: $this->nombre,
            unidadMedida: $this->unidadMedida,
            estado: $this->estado,
            recetaId: $this->recetaId,
            stockPropio: $nuevoStock,
            precioUnitario: $this->precioUnitario,
            precioMayorista: $this->precioMayorista,
            cantidadMinimaMayorista: $this->cantidadMinimaMayorista,
            tipoAfectacionIgv: $this->tipoAfectacionIgv,
        );
    }

    private function validarConfiguracionCompleta(): void
    {
        if ($this->precioUnitario === null || $this->precioUnitario <= 0) {
            throw new \InvalidArgumentException("El precio unitario de «{$this->nombre}» debe ser mayor a cero");
        }

        if ($this->precioMayorista === null || $this->precioMayorista <= 0) {
            throw new \InvalidArgumentException("El precio mayorista de «{$this->nombre}» debe ser mayor a cero");
        }

        if ($this->precioMayorista >= $this->precioUnitario) {
            throw new \InvalidArgumentException("El precio mayorista de «{$this->nombre}» debe ser menor al precio unitario");
        }

        if ($this->cantidadMinimaMayorista === null || $this->cantidadMinimaMayorista < 2) {
            throw new \InvalidArgumentException("La cantidad mínima mayorista de «{$this->nombre}» debe ser al menos 2");
        }

        if ($this->tipoAfectacionIgv === null) {
            throw new \InvalidArgumentException("«{$this->nombre}» debe tener un tipo de afectación de IGV definido");
        }
    }
}
