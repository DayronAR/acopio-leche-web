<?php

declare(strict_types=1);

namespace App\Domain\Services;

use App\Domain\ValueObjects\ContrasenaHash;

/**
 * Puerto hacia el mecanismo real de hashing (RNF-02: nunca texto plano). La implementación
 * concreta vive en Infrastructure porque depende del framework (Hash facade de Laravel).
 */
interface HasherDeContrasena
{
    public function hash(string $contrasenaPlana): ContrasenaHash;

    public function verificar(string $contrasenaPlana, ContrasenaHash $hash): bool;
}
