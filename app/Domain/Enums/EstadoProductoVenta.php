<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * EXTENSIÓN PROPUESTA (Fase 2, pendiente de validar con el interesado): un ProductoVenta nace
 * PENDIENTE_CONFIGURACION (sin insumo/receta vinculado, sin precios) y pasa a CONFIGURADO cuando
 * tiene vínculo y precios válidos — ver App\Domain\ProductoVenta. No hay transición manual de
 * vuelta a pendiente: se recalcula solo, según los datos presentes en cada guardado.
 */
enum EstadoProductoVenta: string
{
    case PENDIENTE_CONFIGURACION = 'PENDIENTE_CONFIGURACION';
    case CONFIGURADO = 'CONFIGURADO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PENDIENTE_CONFIGURACION => 'Pendiente de configurar',
            self::CONFIGURADO => 'Configurado',
        };
    }
}
