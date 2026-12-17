<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UbicacionProveedor extends Model
{
    use HasUuids;

    protected $table = 'ubicaciones_proveedor';

    protected $fillable = ['proveedor_id', 'nombre', 'latitud', 'longitud', 'referencia', 'actual', 'activa'];

    protected function casts(): array
    {
        return [
            'latitud' => 'float',
            'longitud' => 'float',
            'actual' => 'boolean',
            'activa' => 'boolean',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }
}
