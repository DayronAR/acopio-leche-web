<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProduccionDerivado extends Model
{
    use HasUuids;

    protected $table = 'producciones_derivado';

    protected function casts(): array
    {
        return [
            'fecha_produccion' => 'date',
        ];
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'responsable_id');
    }

    /** Una fila por receta producida ese día — ver App\Domain\DetalleProduccionDerivado. */
    public function detalle(): HasMany
    {
        return $this->hasMany(DetalleProduccionDerivado::class, 'produccion_derivado_id');
    }
}
