<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\EstadoReclamo;
use App\Domain\Enums\TipoReclamo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Modelo Eloquent de la tabla reclamos (Fase 9). */
class Reclamo extends Model
{
    use HasUuids;

    protected $table = 'reclamos';

    protected function casts(): array
    {
        return [
            'tipo' => TipoReclamo::class,
            'estado' => EstadoReclamo::class,
            'litros_registrados' => 'float',
            'litros_reclamados' => 'float',
            'fecha' => 'datetime',
            'resuelto_en' => 'datetime',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function entrega(): BelongsTo
    {
        return $this->belongsTo(Entrega::class, 'entrega_id');
    }

    public function liquidacion(): BelongsTo
    {
        return $this->belongsTo(Liquidacion::class, 'liquidacion_id');
    }

    public function resolutor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'resuelto_por');
    }
}
