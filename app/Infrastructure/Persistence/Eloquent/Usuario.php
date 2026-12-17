<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\RolUsuario;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Modelo Eloquent de infraestructura para la tabla `users` (Usuario del dominio, RF-01).
 * No contiene lógica de negocio: eso vive en los casos de uso (app/Application), que trabajan
 * con App\Domain\Usuario (clase plana) y usan este modelo solo para persistencia.
 */
#[Fillable(['nombre_usuario', 'password', 'rol', 'nombre_completo', 'acopiador_id', 'proveedor_id'])]
#[Hidden(['password', 'remember_token'])]
class Usuario extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    protected $table = 'users';

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'rol' => RolUsuario::class,
            'ultimo_intento_fallido_en' => 'datetime',
        ];
    }

    /**
     * Ficha de campo del usuario ACOPIADOR. El centro de acopio se lee a través de ella
     * ($usuario->acopiador->centroAcopio); la tabla users ya no guarda centro_acopio_id.
     */
    public function acopiador(): BelongsTo
    {
        return $this->belongsTo(Acopiador::class, 'acopiador_id');
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    /** Los modelos viven en App\Infrastructure, no en App\Models: el factory se indica a mano. */
    protected static function newFactory(): UsuarioFactory
    {
        return UsuarioFactory::new();
    }
}
