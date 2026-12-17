<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\CategoriaProductoDerivado;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Receta extends Model
{
    use HasUuids;

    protected $table = 'recetas';

    protected $fillable = [
        'nombre_producto', 'categoria',
        'tiempo_preparacion_minutos', 'tiempo_proceso_minutos', 'temperatura_conservacion',
        'activa', 'es_demostracion',
    ];

    protected function casts(): array
    {
        return [
            'categoria' => CategoriaProductoDerivado::class,
            'activa' => 'boolean',
            'es_demostracion' => 'boolean',
        ];
    }

    public function ingredientes(): HasMany
    {
        return $this->hasMany(IngredienteReceta::class, 'receta_id');
    }

    public function productoVenta(): HasOne
    {
        return $this->hasOne(ProductoVenta::class, 'receta_id');
    }
}
