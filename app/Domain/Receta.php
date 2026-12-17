<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\CategoriaProductoDerivado;

/**
 * Ficha técnica de un producto derivado (queso, yogurt, etc.): cómo se hace y con qué
 * ingredientes. Entidad nueva de la web (Fase 5 ampliada), sin equivalente en la app móvil.
 *
 * EXTENSIÓN PROPUESTA (Fase 1.5, pendiente de validar con el interesado): cada ingrediente
 * describe la cantidad para UNA (1) unidad del producto — ya no hay concepto de "rendimiento" o
 * tanda en la receta. Antes una receta rendía N unidades a partir de cantidades por lote; ahora
 * el costo de la receta ES directamente el costo por unidad, y quien registra una producción
 * indica cuántas unidades quiere hacer (ver RegistrarProduccionDerivado).
 *
 * El costo (por unidad, margen) NO vive aquí como campo guardado: se calcula siempre con el
 * precio VIGENTE de cada insumo (ver App\Domain\ValueObjects\CostosReceta::calcular()), para que
 * la ficha técnica muestre siempre el costo de hoy. El costo histórico de una producción puntual
 * sí se guarda — eso vive en ProduccionDerivado, no aquí.
 *
 * `activa` es baja lógica, igual que Proveedor/CentroAcopio/InsumoLacteo: una receta ya usada en
 * producciones no se puede eliminar sin perder esa trazabilidad, así que se desactiva.
 *
 * `esDemostracion` marca una receta de ejemplo sembrada con RecetaDemoSeeder (cantidades de
 * referencia, no la receta real de la planta): nunca la setea el formulario, solo se preserva
 * de un guardado a otro (ver GuardarReceta) para que la ficha técnica pueda advertirlo siempre.
 *
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): el precio de venta y el
 * IGV ya NO viven aquí — se movieron a App\Domain\ProductoVenta (una receta puede tener, o no,
 * un producto de venta vinculado). Esta clase queda solo para "cómo se hace y cuánto cuesta"
 * (costo de ingredientes); "a cuánto se vende" es responsabilidad de ProductoVenta.
 */
final readonly class Receta
{
    /** @param list<IngredienteReceta> $ingredientes */
    public function __construct(
        public string $id,
        public string $nombreProducto,
        public CategoriaProductoDerivado $categoria,
        public int $tiempoPreparacionMinutos,
        public int $tiempoProcesoMinutos,
        public string $temperaturaConservacion,
        public array $ingredientes,
        public bool $activa,
        public bool $esDemostracion = false,
    ) {
        if (trim($this->nombreProducto) === '') {
            throw new \InvalidArgumentException('El nombre del producto de la receta no puede estar vacío');
        }

        if ($this->tiempoPreparacionMinutos < 0 || $this->tiempoProcesoMinutos < 0) {
            throw new \InvalidArgumentException('Los tiempos de una receta no pueden ser negativos');
        }

        if (trim($this->temperaturaConservacion) === '') {
            throw new \InvalidArgumentException('La temperatura de conservación de una receta no puede estar vacía');
        }

        if ($this->ingredientes === []) {
            throw new \InvalidArgumentException('Una receta debe tener al menos un ingrediente');
        }
    }
}
