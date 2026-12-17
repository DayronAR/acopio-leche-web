<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LineaCompra extends Model
{
    use HasUuids;

    protected $table = 'lineas_compra';

    protected function casts(): array
    {
        return [
            'cantidad' => 'float',
            'costo_unitario' => 'float',
            'subtotal' => 'float',
        ];
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function insumo(): BelongsTo
    {
        return $this->belongsTo(InsumoLacteo::class, 'insumo_id');
    }
}
