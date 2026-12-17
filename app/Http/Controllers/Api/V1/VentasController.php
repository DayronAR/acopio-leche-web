<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Ventas\AnularVenta;
use App\Application\Ventas\RegistrarVenta;
use App\Domain\Enums\TipoDocumentoCliente;
use App\Domain\Exceptions\ProductoVentaNoConfiguradoException;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Exceptions\VentaStockInsuficienteException;
use App\Domain\Exceptions\VentaYaAnuladaException;
use App\Domain\ValueObjects\FaltanteProducto;
use App\Domain\Venta as VentaDominio;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AnularVentaApiRequest;
use App\Http\Requests\Api\V1\RegistrarVentaApiRequest;
use App\Infrastructure\Persistence\Eloquent\LineaVenta;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use App\Infrastructure\Persistence\Eloquent\Venta;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Ventas desde la app móvil (docs/api-contrato.md, Fase 8), solo ADMINISTRADOR y solo con
 * conexión: la app no guarda ventas para enviarlas después, porque el stock y el correlativo del
 * comprobante se deciden en el servidor en el momento. Registrar y anular usan los MISMOS casos
 * de uso que la web (RegistrarVenta, AnularVenta), así una venta vale lo mismo venga de donde
 * venga.
 *
 * Los errores de negocio responden 422 (nunca 404): la app trata un 404 como "el servidor
 * todavía no tiene este endpoint".
 */
final class VentasController extends Controller
{
    /** Cuántas ventas devuelve el listado (las más recientes primero). */
    private const LIMITE_LISTADO = 100;

    /**
     * Todos los productos, no solo los vendibles: la app muestra los pendientes de configurar o sin
     * stock deshabilitados con su motivo, igual que el formulario web.
     */
    public function productos(): JsonResponse
    {
        $productos = ProductoVenta::orderBy('nombre')->get()->map(fn (ProductoVenta $p) => [
            'id' => $p->id,
            'nombre' => $p->nombre,
            'unidad_medida' => $p->unidad_medida->value,
            'unidad_etiqueta' => $p->unidad_medida->etiqueta(),
            'vendible' => $p->estado->value === 'CONFIGURADO',
            'estado_etiqueta' => $p->estado->etiqueta(),
            'stock' => $p->stock_propio,
            'precio_unitario' => $this->decimal($p->precio_unitario),
            'precio_mayorista' => $this->decimal($p->precio_mayorista),
            'cantidad_minima_mayorista' => $p->cantidad_minima_mayorista,
        ])->all();

        return response()->json([
            'productos' => $productos,
            'umbral_cliente_varios' => $this->decimal(VentaDominio::UMBRAL_CLIENTE_VARIOS),
        ]);
    }

    public function index(): JsonResponse
    {
        $ventas = Venta::with(['lineas.productoVenta', 'usuario'])
            ->orderByDesc('fecha')
            ->limit(self::LIMITE_LISTADO)
            ->get()
            ->map(fn (Venta $v) => $this->aContrato($v))
            ->all();

        return response()->json(['ventas' => $ventas]);
    }

    public function registrar(RegistrarVentaApiRequest $request, RegistrarVenta $casoDeUso): JsonResponse
    {
        $datos = $request->validated();

        // Idempotente por id: reenviar la misma venta (se perdió la respuesta) devuelve la ya
        // registrada, no vende dos veces.
        $existente = Venta::find($datos['id']);
        if ($existente !== null) {
            return $this->respuesta($existente, aplicado: false);
        }

        $tipoDocumento = filled($datos['tipo_documento_cliente'] ?? null)
            ? TipoDocumentoCliente::from($datos['tipo_documento_cliente'])
            : null;

        try {
            $casoDeUso->ejecutar(
                tipoDocumentoCliente: $tipoDocumento,
                numeroDocumentoCliente: $tipoDocumento !== null ? trim($datos['numero_documento_cliente']) : null,
                nombreCliente: $tipoDocumento !== null ? trim($datos['nombre_cliente']) : null,
                direccionCliente: $tipoDocumento !== null && filled($datos['direccion_cliente'] ?? null) ? trim($datos['direccion_cliente']) : null,
                lineas: array_map(
                    fn (array $l) => ['productoVentaId' => $l['producto_venta_id'], 'cantidad' => (int) $l['cantidad']],
                    $datos['lineas'],
                ),
                fecha: now()->toImmutable(),
                usuarioId: (string) $request->user()->id,
                id: $datos['id'],
            );
        } catch (VentaStockInsuficienteException $e) {
            throw ValidationException::withMessages([
                'lineas' => array_map(
                    fn (FaltanteProducto $f) => "{$f->nombreProducto}: pides {$f->cantidadNecesaria} y hay {$f->cantidadDisponible}.",
                    $e->faltantes,
                ),
            ]);
        } catch (ProductoVentaNoConfiguradoException|RegistroNoEncontradoException $e) {
            throw ValidationException::withMessages(['lineas' => $e->getMessage()]);
        } catch (\InvalidArgumentException $e) {
            // Reglas de cliente del dominio (largo del DNI/RUC, tope de "cliente varios").
            throw ValidationException::withMessages(['cliente' => $e->getMessage()]);
        }

        return $this->respuesta(Venta::findOrFail($datos['id']), aplicado: true);
    }

    public function anular(AnularVentaApiRequest $request, string $id, AnularVenta $casoDeUso): JsonResponse
    {
        try {
            $casoDeUso->ejecutar($id, $request->validated('motivo'), (string) $request->user()->id, now()->toImmutable());
        } catch (RegistroNoEncontradoException|VentaYaAnuladaException $e) {
            throw ValidationException::withMessages(['venta' => $e->getMessage()]);
        }

        return $this->respuesta(Venta::findOrFail($id), aplicado: true);
    }

    private function respuesta(Venta $venta, bool $aplicado): JsonResponse
    {
        $venta->load(['lineas.productoVenta', 'usuario']);

        return response()->json(['venta' => $this->aContrato($venta), 'aplicado' => $aplicado]);
    }

    /** @return array<string, mixed> */
    private function aContrato(Venta $v): array
    {
        return [
            'id' => $v->id,
            'fecha' => $v->fecha->format('Y-m-d\TH:i:sP'),
            'tipo_comprobante' => $v->tipo_comprobante->value,
            'comprobante' => $v->serie.'-'.str_pad((string) $v->correlativo, 6, '0', STR_PAD_LEFT),
            'tipo_documento_cliente' => $v->tipo_documento_cliente?->value,
            'numero_documento_cliente' => $v->numero_documento_cliente,
            'nombre_cliente' => $v->nombre_cliente,
            'direccion_cliente' => $v->direccion_cliente,
            'total' => $this->decimal($v->total),
            'anulada' => $v->anulada,
            'motivo_anulacion' => $v->motivo_anulacion,
            'fecha_anulacion' => $v->fecha_anulacion?->format('Y-m-d\TH:i:sP'),
            'registrada_por' => $v->usuario?->nombre_completo,
            'lineas' => $v->lineas->map(fn (LineaVenta $l) => [
                'producto_venta_id' => $l->producto_venta_id,
                'nombre_producto' => $l->productoVenta?->nombre ?? 'Producto',
                'cantidad' => $l->cantidad,
                'precio_aplicado' => $this->decimal($l->precio_aplicado),
                'tipo_precio' => $l->tipo_precio->value,
                'subtotal' => $this->decimal($l->subtotal),
            ])->values()->all(),
        ];
    }

    private function decimal(float|string|null $valor): ?string
    {
        return $valor === null ? null : number_format((float) $valor, 2, '.', '');
    }
}
