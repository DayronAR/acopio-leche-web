<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IngredienteReceta extends Model
{
    use HasUuids;

    protected $table = 'ingredientes_receta';

    protected $fillable = ['receta_id', 'insumo_id', 'cantidad'];

    protected function casts(): array
    {
        return [
            'cantidad' => 'float',
        ];
    }

    public function receta(): BelongsTo
    {
        return $this->belongsTo(Receta::class, 'receta_id');
    }

    public function insumo(): BelongsTo
    {
        return $this->belongsTo(InsumoLacteo::class, 'insumo_id');
    }
}
