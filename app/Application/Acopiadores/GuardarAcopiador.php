<?php

declare(strict_types=1);

namespace App\Application\Acopiadores;

use App\Domain\Acopiador;
use App\Domain\Repositories\AcopiadorRepositorio;
use Illuminate\Support\Str;

final readonly class GuardarAcopiador
{
    public function __construct(
        private AcopiadorRepositorio $acopiadores,
    ) {}

    /** @param list<string> $sectoresAsignados */
    public function ejecutar(
        ?string $id,
        string $nombre,
        string $centroAcopioId,
        string $vehiculo,
        array $sectoresAsignados,
        ?float $puntoPartidaLatitud = null,
        ?float $puntoPartidaLongitud = null,
    ): Acopiador {
        $acopiador = new Acopiador(
            id: $id ?? (string) Str::uuid(),
            nombre: $nombre,
            centroAcopioId: $centroAcopioId,
            vehiculo: $vehiculo,
            sectoresAsignados: $sectoresAsignados,
            puntoPartidaLatitud: $puntoPartidaLatitud,
            puntoPartidaLongitud: $puntoPartidaLongitud,
        );

        $this->acopiadores->guardar($acopiador);

        return $acopiador;
    }
}
