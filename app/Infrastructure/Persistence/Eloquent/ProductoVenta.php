<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\EstadoProductoVenta;
use App\Domain\Enums\TipoAfectacionIgv;
use App\Domain\Enums\UnidadMedida;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductoVenta extends Model
{
    use HasUuids;

    protected $table = 'productos_venta';

    protected function casts(): array
    {
        return [
            'unidad_medida' => UnidadMedida::class,
            'estado' => EstadoProductoVenta::class,
            'stock_propio' => 'integer',
            'precio_unitario' => 'float',
            'precio_mayorista' => 'float',
            'cantidad_minima_mayorista' => 'integer',
            'tipo_afectacion_igv' => TipoAfectacionIgv::class,
        ];
    }

    public function receta(): BelongsTo
    {
        return $this->belongsTo(Receta::class, 'receta_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoProductoVenta::class, 'producto_venta_id');
    }
}
