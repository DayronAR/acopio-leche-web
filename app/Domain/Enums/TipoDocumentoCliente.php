<?php

declare(strict_types=1);

namespace App\Domain\Enums;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): documento de
 * identificación del cliente de una Venta. DNI = 8 dígitos, RUC = 11 dígitos (formato peruano
 * estándar) — ver App\Domain\Venta::validarCliente().
 */
enum TipoDocumentoCliente: string
{
    case DNI = 'DNI';
    case RUC = 'RUC';

    public function longitudNumero(): int
    {
        return match ($this) {
            self::DNI => 8,
            self::RUC => 11,
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::DNI => 'DNI',
            self::RUC => 'RUC',
        };
    }
}
