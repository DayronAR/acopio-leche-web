<?php

declare(strict_types=1);

namespace App\Domain;

use App\Domain\Enums\TipoActor;

/** Traducido desde `data class Asistencia` de Asistencia.kt. */
final readonly class Asistencia
{
    public function __construct(
        public string $id,
        public string $reunionId,
        public string $actorId,
        public TipoActor $tipoActor,
        public bool $presente,
    ) {}
}
