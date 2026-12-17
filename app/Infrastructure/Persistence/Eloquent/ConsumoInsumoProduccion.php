<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsumoInsumoProduccion extends Model
{
    use HasUuids;

    protected $table = 'consumos_insumo_produccion';

    protected function casts(): array
    {
        return [
            'cantidad_consumida' => 'float',
            'costo_unitario_al_momento' => 'float',
        ];
    }

    public function detalleProduccion(): BelongsTo
    {
        return $this->belongsTo(DetalleProduccionDerivado::class, 'detalle_produccion_derivado_id');
    }

    public function insumo(): BelongsTo
    {
        return $this->belongsTo(InsumoLacteo::class, 'insumo_id');
    }
}
