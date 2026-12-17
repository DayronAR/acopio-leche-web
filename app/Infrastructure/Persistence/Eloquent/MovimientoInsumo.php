<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\TipoAjusteInventario;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoInsumo extends Model
{
    use HasUuids;

    protected $table = 'movimientos_insumo';

    protected function casts(): array
    {
        return [
            'cantidad' => 'float',
            'precio_unitario' => 'float',
            'fecha' => 'datetime',
            'tipo_ajuste' => TipoAjusteInventario::class,
            'ajuste_es_incremento' => 'boolean',
        ];
    }

    public function insumo(): BelongsTo
    {
        return $this->belongsTo(InsumoLacteo::class, 'insumo_id');
    }

    public function detalleProduccion(): BelongsTo
    {
        return $this->belongsTo(DetalleProduccionDerivado::class, 'detalle_produccion_derivado_id');
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function usuarioAjuste(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_ajuste_id');
    }
}
