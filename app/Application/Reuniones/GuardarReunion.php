<?php

declare(strict_types=1);

namespace App\Application\Reuniones;

use App\Domain\Enums\TipoEvento;
use App\Domain\Repositories\ReunionRepositorio;
use App\Domain\Reunion;
use Illuminate\Support\Str;

final readonly class GuardarReunion
{
    public function __construct(
        private ReunionRepositorio $reuniones,
    ) {}

    public function ejecutar(
        ?string $id,
        TipoEvento $tipo,
        string $tema,
        \DateTimeImmutable $fecha,
        int $horaInicioMinutos,
        int $horaFinMinutos,
        string $lugar,
    ): Reunion {
        $reunion = new Reunion(
            id: $id ?? (string) Str::uuid(),
            tipo: $tipo,
            tema: $tema,
            fecha: $fecha,
            horaInicioMinutos: $horaInicioMinutos,
            horaFinMinutos: $horaFinMinutos,
            lugar: $lugar,
        );

        $this->reuniones->guardar($reunion);

        return $reunion;
    }
}
