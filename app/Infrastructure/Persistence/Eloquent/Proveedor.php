<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent;

use App\Domain\Enums\CalificacionProveedor;
use Database\Factories\ProveedorFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Modelo Eloquent de infraestructura para la tabla proveedores (Fase 3). Sin lógica de
 * negocio: eso vive en los casos de uso (app/Application/Proveedores).
 *
 * SoftDeletes es un mecanismo de SINCRONIZACIÓN con la app móvil (endpoint REST de
 * /api/proveedores), no una regla de negocio: es independiente del campo `activo`, que sí es
 * la baja de padrón por RN-11/RN-12 (ver CambiarEstadoProveedor).
 */
class Proveedor extends Model
{
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'proveedores';

    protected $fillable = [
        'nombre', 'documento', 'telefono', 'sector', 'entrega_directa_en_planta',
        'numero_vacas', 'calificacion', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'entrega_directa_en_planta' => 'boolean',
            'activo' => 'boolean',
            'calificacion' => CalificacionProveedor::class,
        ];
    }

    public function entregas(): HasMany
    {
        return $this->hasMany(Entrega::class, 'proveedor_id');
    }

    public function liquidaciones(): HasMany
    {
        return $this->hasMany(Liquidacion::class, 'proveedor_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoEntrega::class, 'proveedor_id');
    }

    public function ubicaciones(): HasMany
    {
        return $this->hasMany(UbicacionProveedor::class, 'proveedor_id');
    }

    /** Los modelos viven en App\Infrastructure, no en App\Models: el factory se indica a mano. */
    protected static function newFactory(): ProveedorFactory
    {
        return ProveedorFactory::new();
    }
}
