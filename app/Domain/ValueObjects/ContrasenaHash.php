<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

/**
 * Resultado de aplicar el hashing de contraseñas: nunca se guarda ni se compara la contraseña
 * en texto plano (RNF-02).
 *
 * Traducido desde ContrasenaHash.kt con una diferencia técnica deliberada: allí es
 * `data class ContrasenaHash(hash, sal)` porque la app móvil implementa su propio SHA-256 +
 * sal en Kotlin puro (para compilar igual en Android y Desktop/JVM desde commonMain). Esta web
 * usa el hashing de contraseñas de Laravel (bcrypt/argon2 vía el facade Hash), que ya incorpora
 * la sal dentro del propio hash — por eso aquí solo hay un campo. La invariante de negocio
 * (RNF-02: nunca texto plano, nunca vacío) se conserva igual.
 */
final readonly class ContrasenaHash
{
    public function __construct(
        public string $hash,
    ) {
        if (trim($this->hash) === '') {
            throw new \InvalidArgumentException('La contraseña hash no puede estar vacía');
        }
    }
}
