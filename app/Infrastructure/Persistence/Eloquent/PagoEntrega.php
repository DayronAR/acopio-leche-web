<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Modelo Eloquent de infraestructura para la tabla pagos_entrega (Fase 4). */
class PagoEntrega extends Model
{
    use HasUuids;

    protected $table = 'pagos_entrega';

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
            'monto' => 'float',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function liquidacion(): BelongsTo
    {
        return $this->belongsTo(Liquidacion::class, 'liquidacion_id');
    }

    public function encargado(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'encargado_id');
    }
}
