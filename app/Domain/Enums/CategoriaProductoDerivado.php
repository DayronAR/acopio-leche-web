<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * Categoría del producto que rinde una Receta, para la cabecera de su ficha técnica. Catálogo
 * cerrado a los derivados lácteos que procesa la planta (ver App\Domain\ProduccionDerivado);
 * OTRO cubre cualquier producto nuevo que no encaje todavía en una categoría propia.
 */
enum CategoriaProductoDerivado: string
{
    case QUESO = 'QUESO';
    case YOGUR = 'YOGUR';
    case MANTEQUILLA = 'MANTEQUILLA';
    case CREMA_DE_LECHE = 'CREMA_DE_LECHE';
    case OTRO = 'OTRO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::QUESO => 'Queso',
            self::YOGUR => 'Yogur',
            self::MANTEQUILLA => 'Mantequilla',
            self::CREMA_DE_LECHE => 'Crema de leche',
            self::OTRO => 'Otro',
        };
    }
}
