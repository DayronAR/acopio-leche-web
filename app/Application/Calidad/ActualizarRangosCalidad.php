<?php

declare(strict_types=1);

namespace App\Application\Calidad;

use App\Domain\Enums\ParametroCalidad;
use App\Domain\RangoCalidad;
use App\Domain\Repositories\RangoCalidadRepositorio;
use Illuminate\Support\Str;

/**
 * Ajusta los rangos que disparan el rechazo automático de calidad (Fase 4). Antes de esta
 * pantalla, esos valores estaban fijos en el código de la app móvil.
 */
final readonly class ActualizarRangosCalidad
{
    public function __construct(
        private RangoCalidadRepositorio $rangos,
    ) {}

    /** @param list<array{parametro: ParametroCalidad, rangoMin: float, rangoMax: float, id: ?string}> $filas */
    public function ejecutar(array $filas, string $actualizadoPorUsuarioId): void
    {
        foreach ($filas as $fila) {
            $this->rangos->guardar(new RangoCalidad(
                id: $fila['id'] ?? (string) Str::uuid(),
                parametro: $fila['parametro'],
                rangoMin: $fila['rangoMin'],
                rangoMax: $fila['rangoMax'],
                actualizadoPor: $actualizadoPorUsuarioId,
            ));
        }
    }
}
