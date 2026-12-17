<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\Services\HasherDeContrasena;
use App\Domain\ValueObjects\ContrasenaHash;
use Illuminate\Support\Facades\Hash;

final class HasherDeContrasenaLaravel implements HasherDeContrasena
{
    public function hash(string $contrasenaPlana): ContrasenaHash
    {
        return new ContrasenaHash(Hash::make($contrasenaPlana));
    }

    public function verificar(string $contrasenaPlana, ContrasenaHash $hash): bool
    {
        return Hash::check($contrasenaPlana, $hash->hash);
    }
}
