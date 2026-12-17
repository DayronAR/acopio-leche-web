<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\TipoEvento;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Reunion extends Model
{
    use HasUuids;

    protected $table = 'reuniones';

    protected $fillable = ['tipo', 'tema', 'fecha', 'hora_inicio_minutos', 'hora_fin_minutos', 'lugar'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoEvento::class,
            'fecha' => 'date',
        ];
    }
}
