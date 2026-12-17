<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\Turno;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Modelo Eloquent de infraestructura para la tabla entregas (Fase 4). Sin lógica de negocio:
 * eso vive en los casos de uso (app/Application/Calidad, app/Application/Liquidaciones).
 */
class Entrega extends Model
{
    use HasUuids;

    protected $table = 'entregas';

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'turno' => Turno::class,
            'estado_hora_salida' => 'datetime',
            'estado_cancelacion_fecha_hora' => 'datetime',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function acopiador(): BelongsTo
    {
        return $this->belongsTo(Acopiador::class, 'acopiador_id');
    }

    public function centroAcopio(): BelongsTo
    {
        return $this->belongsTo(CentroAcopio::class, 'centro_acopio_id');
    }

    public function analisisCalidad(): HasOne
    {
        return $this->hasOne(AnalisisCalidad::class, 'entrega_id');
    }

    public function estadoCancelacionPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'estado_cancelacion_por');
    }
}
