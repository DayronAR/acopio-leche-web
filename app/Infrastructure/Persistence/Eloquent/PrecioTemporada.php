<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Database\Factories\PrecioTemporadaFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrecioTemporada extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'precios_temporada';

    protected $fillable = ['nombre_temporada', 'fecha_inicio', 'fecha_fin', 'precio_por_litro', 'actualizado_por'];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'precio_por_litro' => 'float',
        ];
    }

    public function actualizadoPorUsuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'actualizado_por');
    }

    /** Los modelos viven en App\Infrastructure, no en App\Models: el factory se indica a mano. */
    protected static function newFactory(): PrecioTemporadaFactory
    {
        return PrecioTemporadaFactory::new();
    }
}
