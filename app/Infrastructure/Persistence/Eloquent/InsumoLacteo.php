<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\OrigenIngresoInsumo;
use App\Domain\Enums\UnidadMedida;
use Database\Factories\InsumoLacteoFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InsumoLacteo extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'insumos_lacteos';

    protected $fillable = [
        'nombre_insumo', 'cantidad_disponible', 'unidad_medida', 'precio_por_unidad',
        'stock_minimo', 'activo', 'fecha_ingreso', 'origen_ingreso',
    ];

    protected function casts(): array
    {
        return [
            'fecha_ingreso' => 'date',
            'cantidad_disponible' => 'float',
            'unidad_medida' => UnidadMedida::class,
            'precio_por_unidad' => 'float',
            'stock_minimo' => 'float',
            'activo' => 'boolean',
            'origen_ingreso' => OrigenIngresoInsumo::class,
        ];
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInsumo::class, 'insumo_id');
    }

    /** Para la alerta visual del listado (duplica App\Domain\InsumoLacteo::stockBajo() a
     * propósito: esta es una conveniencia de lectura sobre el modelo, no una regla de negocio —
     * las pantallas de solo consulta de este proyecto ya leen Eloquent directo, sin repositorio). */
    public function stockBajo(): bool
    {
        return $this->cantidad_disponible <= $this->stock_minimo;
    }

    /** Los modelos viven en App\Infrastructure, no en App\Models: el factory se indica a mano. */
    protected static function newFactory(): InsumoLacteoFactory
    {
        return InsumoLacteoFactory::new();
    }
}
