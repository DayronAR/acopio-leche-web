<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Compra extends Model
{
    use HasUuids;

    protected $table = 'compras';

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
            'anulada' => 'boolean',
            'fecha_anulacion' => 'datetime',
        ];
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(LineaCompra::class, 'compra_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function usuarioAnulacion(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_anulacion_id');
    }
}
