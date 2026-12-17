<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\PrecioTemporada;

interface PrecioTemporadaRepositorio
{
    public function guardar(PrecioTemporada $precio): void;

    public function buscarPorId(string $id): ?PrecioTemporada;

    /** @return list<PrecioTemporada> */
    public function listarTodos(): array;

    /**
     * El precio vigente en $fecha, o null si ninguna temporada la cubre — "fallar de forma
     * visible" es responsabilidad de quien llama (ver ObtenerPrecioVigente), no de este método.
     * Si hay temporadas solapadas, prevalece la de fechaInicio más reciente.
     */
    public function buscarVigenteEn(\DateTimeImmutable $fecha): ?PrecioTemporada;
}
