<?php

declare(strict_types=1);

namespace App\Application\CentrosAcopio;

use App\Domain\CentroAcopio;
use App\Domain\Enums\TipoCentroAcopio;
use App\Domain\Repositories\CentroAcopioRepositorio;
use Illuminate\Support\Str;

final readonly class GuardarCentroAcopio
{
    public function __construct(
        private CentroAcopioRepositorio $centros,
    ) {}

    public function ejecutar(
        ?string $id,
        string $nombre,
        string $ubicacion,
        float $capacidadLitrosDia,
        float $capacidadTanqueLitros,
        TipoCentroAcopio $tipoCentro,
        bool $activo,
        ?float $latitud = null,
        ?float $longitud = null,
    ): CentroAcopio {
        $centro = new CentroAcopio(
            id: $id ?? (string) Str::uuid(),
            nombre: $nombre,
            ubicacion: $ubicacion,
            capacidadLitrosDia: $capacidadLitrosDia,
            activo: $activo,
            capacidadTanqueLitros: $capacidadTanqueLitros,
            tipoCentro: $tipoCentro,
            latitud: $latitud,
            longitud: $longitud,
        );

        $this->centros->guardar($centro);

        return $centro;
    }
}
