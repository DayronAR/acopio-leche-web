<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\TipoPrecioVenta;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LineaVenta extends Model
{
    use HasUuids;

    protected $table = 'lineas_venta';

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'precio_aplicado' => 'float',
            'tipo_precio' => TipoPrecioVenta::class,
            'subtotal' => 'float',
            'tipo_afectacion_igv' => TipoAfectacionIgv::class,
            'tasa_igv' => 'float',
        ];
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    public function productoVenta(): BelongsTo
    {
        return $this->belongsTo(ProductoVenta::class, 'producto_venta_id');
    }
}
