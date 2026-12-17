<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\TipoMovimientoProducto;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoProductoVenta extends Model
{
    use HasUuids;

    protected $table = 'movimientos_producto_venta';

    protected function casts(): array
    {
        return [
            'tipo' => TipoMovimientoProducto::class,
            'cantidad' => 'integer',
            'fecha' => 'datetime',
        ];
    }

    public function productoVenta(): BelongsTo
    {
        return $this->belongsTo(ProductoVenta::class, 'producto_venta_id');
    }

    public function produccion(): BelongsTo
    {
        return $this->belongsTo(ProduccionDerivado::class, 'produccion_derivado_id');
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }
}
