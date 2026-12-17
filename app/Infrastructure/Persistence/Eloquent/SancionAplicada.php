<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SancionAplicada extends Model
{
    use HasUuids;

    protected $table = 'sanciones_aplicadas';

    protected $fillable = ['proveedor_id', 'fecha', 'tipo', 'semana_inicio', 'monto_multa'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'semana_inicio' => 'date',
            'monto_multa' => 'float',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }
}
