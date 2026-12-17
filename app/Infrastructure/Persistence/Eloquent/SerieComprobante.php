<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\TipoComprobante;
use Illuminate\Database\Eloquent\Model;

class SerieComprobante extends Model
{
    protected $table = 'series_comprobante';

    protected $primaryKey = 'serie';

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'tipo_comprobante' => TipoComprobante::class,
            'correlativo_actual' => 'integer',
        ];
    }
}
