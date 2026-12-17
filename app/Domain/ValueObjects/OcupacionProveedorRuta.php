<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

/**
 * Regla confirmada por el usuario: un proveedor activo solo puede estar en UNA ruta EN_CURSO a
 * la vez, sin importar fecha ni acopiador (reemplaza la variante "misma fecha" de la Fase 1).
 * Detalle exacto (qué ruta, qué acopiador) para bloquear GuardarRutaAcopio y para deshabilitar
 * la opción en el selector.
 */
final readonly class OcupacionProveedorRuta
{
    public function __construct(
        public string $proveedorId,
        public string $nombreProveedor,
        public string $rutaId,
        public string $nombreRuta,
        public string $nombreAcopiador,
    ) {}
}
