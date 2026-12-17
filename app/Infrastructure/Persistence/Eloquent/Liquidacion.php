<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Modelo Eloquent de infraestructura para la tabla liquidaciones (Fase 4). */
class Liquidacion extends Model
{
    use HasUuids;

    protected $table = 'liquidaciones';

    protected function casts(): array
    {
        return [
            'semana_inicio' => 'date',
            'fecha_pago' => 'date',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoEntrega::class, 'liquidacion_id');
    }
}
