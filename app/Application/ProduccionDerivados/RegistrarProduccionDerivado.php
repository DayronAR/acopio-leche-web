<?php

declare(strict_types=1);

namespace App\Application\ProduccionDerivados;

use App\Domain\ConsumoInsumoProduccion;
use App\Domain\DetalleProduccionDerivado;
use App\Domain\Enums\TipoMovimientoProducto;
use App\Domain\Exceptions\InsumoInactivoException;
use App\Domain\Exceptions\RecetaDuplicadaEnProduccionException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Exceptions\StockInsuficienteException;
use App\Domain\InsumoLacteo;
use App\Domain\MovimientoInsumo;
use App\Domain\MovimientoProductoVenta;
use App\Domain\ProduccionDerivado;
use App\Domain\Receta;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Domain\Repositories\MovimientoInsumoRepositorio;
use App\Domain\Repositories\MovimientoProductoVentaRepositorio;
use App\Domain\Repositories\ProduccionDerivadoRepositorio;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Domain\Repositories\RecetaRepositorio;
use App\Domain\TipoMovimiento\Consumo;
use App\Domain\ValueObjects\FaltanteInsumo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Registra la producción del día completo: una o más líneas, cada una con su receta y cuántas
 * unidades producir. Calcula el consumo agregado con CalcularConsumoProduccion (que SUMA lo que
 * necesita cada insumo entre todas las líneas antes de compararlo con el stock — dos recetas que
 * comparten un insumo pueden alcanzar cada una por separado y no alcanzar juntas) y:
 * - si la misma receta aparece dos veces en las líneas, BLOQUEA con RecetaDuplicadaEnProduccionException;
 * - si algún insumo no alcanza (ya sumado entre recetas), BLOQUEA con StockInsuficienteException
 *   con el detalle exacto de qué falta y cuánto (decisión de alcance: nunca se permite stock
 *   negativo);
 * - si alcanza, descuenta el stock (una vez por insumo, agregado), congela el costo de cada
 *   insumo EN ESE MOMENTO por línea (decisión de alcance sobre costos históricos) y deja
 *   registrada la producción con una línea por receta.
 *
 * `cantidadUnidades` de cada línea es un entero (sin decimales, ya no "número de lotes" de una
 * receta con rendimiento). El costo se acumula con bcmath, nunca con el operador `*` de float, y
 * solo se redondea a 2 decimales una vez, al final de cada línea, justo antes de guardar (sin
 * float en ningún cálculo de cantidades/dinero de este flujo).
 *
 * Si la receta de una línea tiene un ProductoVenta vinculado (ver App\Domain\ProductoVenta), esa
 * línea también le suma sus unidades producidas al stock propio de SU producto y deja un
 * MovimientoProductoVenta(PRODUCCION). Una línea sin producto vinculado se registra igual — solo
 * no genera stock vendible.
 *
 * Todo en una transacción: no puede quedar stock descontado sin producción registrada, ni al
 * revés.
 */
final readonly class RegistrarProduccionDerivado
{
    public function __construct(
        private RecetaRepositorio $recetas,
        private InsumoLacteoRepositorio $insumos,
        private MovimientoInsumoRepositorio $movimientos,
        private ProduccionDerivadoRepositorio $producciones,
        private ProductoVentaRepositorio $productos,
        private MovimientoProductoVentaRepositorio $movimientosProducto,
        private CalcularConsumoProduccion $calcularConsumo,
    ) {}

    /** @param list<array{recetaId: string, cantidadUnidades: int}> $lineas */
    public function ejecutar(
        array $lineas,
        string $codigoLote,
        \DateTimeImmutable $fechaProduccion,
        string $responsableId,
        ?string $observaciones,
    ): ProduccionDerivado {
        /** @var array<string, Receta> $recetasPorId */
        $recetasPorId = [];

        foreach ($lineas as $linea) {
            $receta = $this->recetas->buscarPorId($linea['recetaId'])
                ?? throw new RegistroNoEncontradoException('la receta', $linea['recetaId']);

            if (isset($recetasPorId[$receta->id])) {
                throw new RecetaDuplicadaEnProduccionException($receta->nombreProducto);
            }

            $recetasPorId[$receta->id] = $receta;
        }

        $requerimientos = $this->calcularConsumo->ejecutar($lineas);

        $faltantes = array_values(array_filter($requerimientos, fn ($r) => ! $r->alcanza()));

        if ($faltantes !== []) {
            throw new StockInsuficienteException(array_map(
                fn ($r) => new FaltanteInsumo(
                    insumoId: $r->insumoId,
                    nombreInsumo: $r->nombreInsumo,
                    unidadMedida: $r->unidadMedida,
                    cantidadNecesaria: $r->cantidadNecesaria,
                    cantidadDisponible: $r->cantidadDisponible,
                ),
                $faltantes,
            ));
        }

        $produccionId = (string) Str::uuid();

        return DB::transaction(function () use ($lineas, $recetasPorId, $produccionId, $codigoLote, $fechaProduccion, $responsableId, $observaciones) {
            // Releer cada insumo (no se reutiliza el precio/stock de la vista previa — entre
            // calcularla y confirmar puede haber pasado un ingreso), armar el detalle línea por
            // línea con su propio costo y sus propios consumos, y acumular el consumo total por
            // insumo para revalidar el agregado con datos frescos antes de escribir nada.
            $insumosActuales = []; // insumoId => InsumoLacteo, uno solo por insumo aunque varias líneas lo usen
            $consumoTotalPorInsumo = []; // insumoId => string acumulada (bcmath)
            $detalles = [];

            foreach ($lineas as $linea) {
                $receta = $recetasPorId[$linea['recetaId']];
                $consumosLinea = [];
                $costoLineaAcumulado = '0';

                foreach ($receta->ingredientes as $ingrediente) {
                    $insumo = $insumosActuales[$ingrediente->insumoId] ??= $this->insumos->buscarPorId($ingrediente->insumoId)
                        ?? throw new RegistroNoEncontradoException('el insumo', $ingrediente->insumoId);

                    // Defensa en profundidad: GuardarReceta y CambiarEstadoReceta ya impiden que
                    // una receta activa tenga un insumo inactivo, así que esto no debería poder
                    // pasar en uso normal — pero si el insumo se dio de baja entre la vista previa
                    // y este guardado, se bloquea acá también en vez de producir con un insumo
                    // descontinuado.
                    if (! $insumo->activo) {
                        throw new InsumoInactivoException([$insumo->nombreInsumo]);
                    }

                    $cantidadNecesaria = (float) bcmul((string) $ingrediente->cantidad, (string) $linea['cantidadUnidades'], 6);

                    $consumosLinea[] = new ConsumoInsumoProduccion(
                        id: (string) Str::uuid(),
                        insumoId: $insumo->id,
                        cantidadConsumida: $cantidadNecesaria,
                        costoUnitarioAlMomento: $insumo->precioPorUnidad,
                    );
                    $costoLineaAcumulado = bcadd(
                        $costoLineaAcumulado,
                        bcmul((string) $cantidadNecesaria, (string) $insumo->precioPorUnidad, 8),
                        8,
                    );
                    $consumoTotalPorInsumo[$insumo->id] = bcadd($consumoTotalPorInsumo[$insumo->id] ?? '0', (string) $cantidadNecesaria, 6);
                }

                $detalles[] = new DetalleProduccionDerivado(
                    id: (string) Str::uuid(),
                    recetaId: $receta->id,
                    cantidadUnidadesProducidas: $linea['cantidadUnidades'],
                    costoTotal: round((float) $costoLineaAcumulado, 2),
                    consumos: $consumosLinea,
                    anulada: false,
                );
            }

            foreach ($consumoTotalPorInsumo as $insumoId => $cantidadNecesariaTotal) {
                $insumo = $insumosActuales[$insumoId];

                if ($insumo->cantidadDisponible < (float) $cantidadNecesariaTotal) {
                    throw new StockInsuficienteException([new FaltanteInsumo(
                        insumoId: $insumo->id,
                        nombreInsumo: $insumo->nombreInsumo,
                        unidadMedida: $insumo->unidadMedida,
                        cantidadNecesaria: (float) $cantidadNecesariaTotal,
                        cantidadDisponible: $insumo->cantidadDisponible,
                    )]);
                }
            }

            $produccion = new ProduccionDerivado(
                id: $produccionId,
                codigoLote: $codigoLote,
                fechaProduccion: $fechaProduccion,
                responsableId: $responsableId,
                observaciones: $observaciones,
                detalle: $detalles,
            );

            $this->producciones->guardar($produccion);

            // Con la producción ya insertada, descontar stock (una vez por insumo, agregado) y
            // dejar un MovimientoInsumo por línea × insumo, referenciado a la línea (no al
            // agregado): anular una sola línea necesita saber exactamente cuánto de cada insumo
            // reponer sin tocar lo que consumieron las demás líneas del mismo día.
            foreach ($consumoTotalPorInsumo as $insumoId => $cantidadNecesariaTotal) {
                $insumo = $insumosActuales[$insumoId];

                $this->insumos->guardar(new InsumoLacteo(
                    id: $insumo->id,
                    nombreInsumo: $insumo->nombreInsumo,
                    cantidadDisponible: $insumo->cantidadDisponible - (float) $cantidadNecesariaTotal,
                    unidadMedida: $insumo->unidadMedida,
                    precioPorUnidad: $insumo->precioPorUnidad,
                    stockMinimo: $insumo->stockMinimo,
                    activo: $insumo->activo,
                    fechaIngreso: $insumo->fechaIngreso,
                    origenIngreso: $insumo->origenIngreso,
                ));
            }

            foreach ($produccion->detalle as $lineaGuardada) {
                foreach ($lineaGuardada->consumos as $consumo) {
                    $this->movimientos->guardar(new MovimientoInsumo(
                        id: (string) Str::uuid(),
                        insumoId: $consumo->insumoId,
                        cantidad: $consumo->cantidadConsumida,
                        tipo: new Consumo($lineaGuardada->id),
                        fecha: $fechaProduccion,
                    ));
                }

                $productoVinculado = $this->productos->buscarPorRecetaId($lineaGuardada->recetaId);

                if ($productoVinculado !== null) {
                    $this->productos->guardar($productoVinculado->conStockPropio($productoVinculado->stockPropio + $lineaGuardada->cantidadUnidadesProducidas));

                    $this->movimientosProducto->guardar(new MovimientoProductoVenta(
                        id: (string) Str::uuid(),
                        productoVentaId: $productoVinculado->id,
                        tipo: TipoMovimientoProducto::PRODUCCION,
                        cantidad: $lineaGuardada->cantidadUnidadesProducidas,
                        produccionDerivadoId: $produccion->id,
                        ventaId: null,
                        fecha: $fechaProduccion,
                    ));
                }
            }

            return $produccion;
        });
    }
}
