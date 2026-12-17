<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\AnalisisCalidad;

interface AnalisisCalidadRepositorio
{
    public function guardar(AnalisisCalidad $analisis): void;
}
