<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetalleProduccionDerivado extends Model
{
    use HasUuids;

    protected $table = 'detalle_produccion_derivado';

    protected function casts(): array
    {
        return [
            'cantidad_unidades_producidas' => 'integer',
            'costo_total' => 'float',
            'anulada' => 'boolean',
        ];
    }

    public function produccion(): BelongsTo
    {
        return $this->belongsTo(ProduccionDerivado::class, 'produccion_derivado_id');
    }

    public function receta(): BelongsTo
    {
        return $this->belongsTo(Receta::class, 'receta_id');
    }

    public function consumos(): HasMany
    {
        return $this->hasMany(ConsumoInsumoProduccion::class, 'detalle_produccion_derivado_id');
    }

    /** Conveniencia de lectura (ver InsumoLacteo::stockBajo()): duplica
     * App\Domain\DetalleProduccionDerivado::costoPorUnidad() para las pantallas de solo consulta. */
    public function costoPorUnidad(): float
    {
        return $this->cantidad_unidades_producidas > 0 ? $this->costo_total / $this->cantidad_unidades_producidas : 0.0;
    }
}
