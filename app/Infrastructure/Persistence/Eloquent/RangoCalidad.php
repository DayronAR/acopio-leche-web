<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\ParametroCalidad;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RangoCalidad extends Model
{
    use HasUuids;

    protected $table = 'rangos_calidad';

    protected $fillable = ['parametro', 'rango_min', 'rango_max', 'actualizado_por'];

    protected function casts(): array
    {
        return [
            'parametro' => ParametroCalidad::class,
            'rango_min' => 'float',
            'rango_max' => 'float',
        ];
    }
}
