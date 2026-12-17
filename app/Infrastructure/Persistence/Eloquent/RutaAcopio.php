<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\EstadoRuta;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RutaAcopio extends Model
{
    use HasUuids;

    protected $table = 'rutas_acopio';

    protected $fillable = ['nombre', 'acopiador_id', 'centro_sector_id', 'fecha', 'estado', 'volumen_descargado_litros', 'fecha_hora_cierre'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'estado' => EstadoRuta::class,
            'fecha_hora_cierre' => 'datetime',
        ];
    }

    public function acopiador(): BelongsTo
    {
        return $this->belongsTo(Acopiador::class, 'acopiador_id');
    }

    public function centroSector(): BelongsTo
    {
        return $this->belongsTo(CentroAcopio::class, 'centro_sector_id');
    }

    public function paradas(): HasMany
    {
        return $this->hasMany(ParadaRuta::class, 'ruta_acopio_id')->orderBy('orden');
    }
}
