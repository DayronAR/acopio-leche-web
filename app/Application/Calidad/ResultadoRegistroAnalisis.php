<?php

declare(strict_types=1);

namespace App\Application\Calidad;

use App\Domain\AnalisisCalidad;
use App\Domain\Entrega;

final readonly class ResultadoRegistroAnalisis
{
    public function __construct(
        public AnalisisCalidad $analisis,
        public Entrega $entrega,
    ) {}
}
