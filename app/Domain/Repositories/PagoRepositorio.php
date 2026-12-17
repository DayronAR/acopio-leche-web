<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\PagoEntrega;

interface PagoRepositorio
{
    public function guardar(PagoEntrega $pago): void;
}
