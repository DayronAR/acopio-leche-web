<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Database\Factories\AcopiadorFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Acopiador extends Model
{
    use HasFactory;
    use HasUuids;

    protected $table = 'acopiadores';

    protected $fillable = ['nombre', 'centro_acopio_id', 'vehiculo', 'sectores_asignados', 'punto_partida_latitud', 'punto_partida_longitud'];

    protected function casts(): array
    {
        return [
            'sectores_asignados' => 'array',
            'punto_partida_latitud' => 'float',
            'punto_partida_longitud' => 'float',
        ];
    }

    public function centroAcopio(): BelongsTo
    {
        return $this->belongsTo(CentroAcopio::class, 'centro_acopio_id');
    }

    /** Los modelos viven en App\Infrastructure, no en App\Models: el factory se indica a mano. */
    protected static function newFactory(): AcopiadorFactory
    {
        return AcopiadorFactory::new();
    }
}
