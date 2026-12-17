<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\EstadoParada;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParadaRuta extends Model
{
    use HasUuids;

    protected $table = 'paradas_ruta';

    protected $fillable = ['ruta_acopio_id', 'orden', 'proveedor_id', 'estado_parada', 'ubicacion_proveedor_id'];

    protected function casts(): array
    {
        return [
            'estado_parada' => EstadoParada::class,
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function ubicacionProveedor(): BelongsTo
    {
        return $this->belongsTo(UbicacionProveedor::class, 'ubicacion_proveedor_id');
    }

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(RutaAcopio::class, 'ruta_acopio_id');
    }
}
