<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\CriterioAnalisis;
use App\Domain\Enums\OrigenDatoAnalisis;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Modelo Eloquent de infraestructura para la tabla analisis_calidad (Fase 4). */
class AnalisisCalidad extends Model
{
    use HasUuids;

    protected $table = 'analisis_calidad';

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
            'criterio_seleccion' => CriterioAnalisis::class,
            'origen_dato' => OrigenDatoAnalisis::class,
            'firma_productor_presente' => 'boolean',
        ];
    }

    public function entrega(): BelongsTo
    {
        return $this->belongsTo(Entrega::class, 'entrega_id');
    }
}
