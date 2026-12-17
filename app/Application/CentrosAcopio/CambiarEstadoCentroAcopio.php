<?php

declare(strict_types=1);

namespace App\Application\CentrosAcopio;

use App\Domain\CentroAcopio;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Repositories\CentroAcopioRepositorio;

final readonly class CambiarEstadoCentroAcopio
{
    public function __construct(
        private CentroAcopioRepositorio $centros,
    ) {}

    public function ejecutar(string $id, bool $activo): void
    {
        $centro = $this->centros->buscarPorId($id);

        if ($centro === null) {
            throw new RegistroNoEncontradoException('el centro de acopio', $id);
        }

        $this->centros->guardar(new CentroAcopio(
            id: $centro->id,
            nombre: $centro->nombre,
            ubicacion: $centro->ubicacion,
            capacidadLitrosDia: $centro->capacidadLitrosDia,
            activo: $activo,
            capacidadTanqueLitros: $centro->capacidadTanqueLitros,
            tipoCentro: $centro->tipoCentro,
        ));
    }
}
