<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\TipoCentroAcopio;
use Database\Factories\CentroAcopioFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Modelo mínimo para la tabla centros_acopio. Se usa por ahora solo para poblar el selector de
 * centro de acopio al crear un usuario ACOPIADOR (Fase 2); el CRUD completo llega en la Fase 3.
 */
class CentroAcopio extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'centros_acopio';

    protected $fillable = ['nombre', 'ubicacion', 'capacidad_litros_dia', 'activo', 'capacidad_tanque_litros', 'tipo_centro', 'latitud', 'longitud'];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'tipo_centro' => TipoCentroAcopio::class,
            'latitud' => 'float',
            'longitud' => 'float',
        ];
    }

    /** Los modelos viven en App\Infrastructure, no en App\Models: el factory se indica a mano. */
    protected static function newFactory(): CentroAcopioFactory
    {
        return CentroAcopioFactory::new();
    }
}
