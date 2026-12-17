<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\TipoEventoInsumo;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventoEstadoInsumo extends Model
{
    use HasUuids;

    protected $table = 'eventos_estado_insumo';

    protected function casts(): array
    {
        return [
            'tipo' => TipoEventoInsumo::class,
            'fecha' => 'datetime',
        ];
    }

    public function insumo(): BelongsTo
    {
        return $this->belongsTo(InsumoLacteo::class, 'insumo_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
