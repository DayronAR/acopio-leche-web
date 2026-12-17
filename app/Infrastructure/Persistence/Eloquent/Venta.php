<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\TipoComprobante;
use App\Domain\Enums\TipoDocumentoCliente;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venta extends Model
{
    use HasUuids;

    protected $table = 'ventas';

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
            'tipo_documento_cliente' => TipoDocumentoCliente::class,
            'total' => 'float',
            'anulada' => 'boolean',
            'fecha_anulacion' => 'datetime',
            'tipo_comprobante' => TipoComprobante::class,
            'correlativo' => 'integer',
        ];
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(LineaVenta::class, 'venta_id');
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
