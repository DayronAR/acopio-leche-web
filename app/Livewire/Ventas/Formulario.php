<?php

declare(strict_types=1);

namespace App\Livewire\Ventas;

use App\Application\Clientes\ConsultaDocumentoNoDisponibleException;
use App\Application\Clientes\ConsultarDocumento;
use App\Application\Ventas\CalcularLineasVenta;
use App\Application\Ventas\RegistrarVenta;
use App\Domain\Enums\TipoDocumentoCliente;
use App\Domain\Exceptions\VentaStockInsuficienteException;
use App\Domain\ValueObjects\FaltanteProducto;
use App\Domain\ValueObjects\LineaVentaCalculada;
use App\Domain\Venta;
use App\Infrastructure\Persistence\Eloquent\ProductoVenta;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * EXTENSIÓN PROPUESTA (Fase 3, pendiente de validar con el interesado): la vista previa (precio
 * aplicado, subtotal, si alcanza el stock) se recalcula en vivo con la MISMA fórmula que valida
 * el registro real (CalcularLineasVenta) — nunca dos cálculos que puedan divergir, mismo criterio
 * que ProduccionDerivados\Formulario.
 *
 * "Cliente varios": tipoDocumentoCliente vacío. Los datos de identificación se limpian solos al
 * elegirlo (updatedTipoDocumentoCliente) para no guardar restos de un cliente identificado antes.
 */
class Formulario extends Component
{
    public string $tipoDocumentoCliente = '';

    public string $numeroDocumentoCliente = '';

    public string $nombreCliente = '';

    public string $direccionCliente = '';

    /** Resultado de la consulta del DNI/RUC (aviso de RUC no activo, "no encontrado", etc.). */
    public ?string $avisoDocumento = null;

    /** Nombre que puso la última consulta: si el usuario no lo cambió, una consulta nueva lo reemplaza. */
    public string $nombreAutocompletado = '';

    /** @var array<int, array{productoVentaId: string, cantidad: string}> */
    public array $lineas = [];

    public string $productoParaAgregar = '';

    public string $cantidadParaAgregar = '';

    /** @var list<array{productoVentaId: string, nombreProducto: string, cantidad: int, precioAplicado: float, tipoPrecio: string, subtotal: float, cantidadDisponible: int, alcanza: bool}> */
    public array $lineasCalculadas = [];

    public float $total = 0.0;

    /** @var list<array{productoVentaId: string, nombreProducto: string, cantidadNecesaria: int, cantidadDisponible: int, cantidadFaltante: int}> */
    public array $faltantes = [];

    /**
     * Al completar los dígitos del DNI (8) o RUC (11) busca el nombre y la dirección. Nunca pisa
     * lo que el usuario escribió a mano; si la consulta no está disponible, se sigue a mano.
     */
    public function updatedNumeroDocumentoCliente(ConsultarDocumento $consultar): void
    {
        $this->avisoDocumento = null;
        if ($this->tipoDocumentoCliente === '') {
            return;
        }
        $tipo = TipoDocumentoCliente::from($this->tipoDocumentoCliente);
        $numero = trim($this->numeroDocumentoCliente);
        if (! ctype_digit($numero) || strlen($numero) !== $tipo->longitudNumero()) {
            return;
        }

        try {
            $datos = $consultar->ejecutar($tipo, $numero);
        } catch (ConsultaDocumentoNoDisponibleException $e) {
            $this->avisoDocumento = $e->getMessage();

            return;
        }

        if ($datos === null) {
            $this->avisoDocumento = 'No se encontró ese '.$tipo->etiqueta().'. Revisa el número o escribe los datos a mano.';

            return;
        }

        if ($this->nombreCliente === '' || $this->nombreCliente === $this->nombreAutocompletado) {
            $this->nombreCliente = $datos->nombre;
            $this->nombreAutocompletado = $datos->nombre;
        }
        if ($this->direccionCliente === '' && $datos->direccion !== null) {
            $this->direccionCliente = $datos->direccion;
        }
        $this->avisoDocumento = $datos->advertencia();
    }

    public function updatedTipoDocumentoCliente(): void
    {
        $this->avisoDocumento = null;
        if ($this->tipoDocumentoCliente === '') {
            $this->numeroDocumentoCliente = '';
            $this->nombreCliente = '';
            $this->direccionCliente = '';
        }
    }

    /**
     * Si el producto ya está en el carrito, la cantidad nueva se SUMA a la línea existente (no se
     * crean dos filas del mismo producto): así CalcularLineasVenta siempre recibe como mucho una
     * línea por producto, igual que RegistrarVenta, y nunca hay que fusionar nada más adelante.
     * La cantidad TOTAL resultante es la que decide el precio (unitario/mayorista) — fusionar 3 y
     * luego 2 de un producto con mínimo mayorista 5 pasa a precio mayorista sobre las 5, no sobre
     * cada parte por separado.
     */
    public function agregarLinea(CalcularLineasVenta $calcularLineas): void
    {
        $this->validate([
            'productoParaAgregar' => ['required', 'uuid'],
            'cantidadParaAgregar' => ['required', 'integer', 'min:1'],
        ], [], ['productoParaAgregar' => 'producto', 'cantidadParaAgregar' => 'cantidad']);

        $indiceExistente = null;
        $cantidadExistente = 0;

        foreach ($this->lineas as $indice => $linea) {
            if ($linea['productoVentaId'] === $this->productoParaAgregar) {
                $indiceExistente = $indice;
                $cantidadExistente = (int) $linea['cantidad'];
                break;
            }
        }

        $cantidadTotal = $cantidadExistente + (int) $this->cantidadParaAgregar;

        $calculada = $calcularLineas->ejecutar([
            ['productoVentaId' => $this->productoParaAgregar, 'cantidad' => $cantidadTotal],
        ])[0];

        if (! $calculada->alcanza()) {
            $disponibleParaEsteIntento = max(0, $calculada->cantidadDisponible - $cantidadExistente);
            $this->addError('cantidadParaAgregar', "Disponible: {$disponibleParaEsteIntento}");

            return;
        }

        if ($indiceExistente !== null) {
            $this->lineas[$indiceExistente]['cantidad'] = (string) $cantidadTotal;
        } else {
            $this->lineas[] = ['productoVentaId' => $this->productoParaAgregar, 'cantidad' => (string) $cantidadTotal];
        }

        $this->productoParaAgregar = '';
        $this->cantidadParaAgregar = '';
        $this->actualizarVistaPrevia();
    }

    public function quitarLinea(int $indice): void
    {
        unset($this->lineas[$indice]);
        $this->lineas = array_values($this->lineas);
        $this->actualizarVistaPrevia();
    }

    private function actualizarVistaPrevia(): void
    {
        $this->faltantes = [];
        $this->lineasCalculadas = [];
        $this->total = 0.0;

        if ($this->lineas === []) {
            return;
        }

        $calculadas = app(CalcularLineasVenta::class)->ejecutar(array_map(
            fn (array $l) => ['productoVentaId' => $l['productoVentaId'], 'cantidad' => (int) $l['cantidad']],
            $this->lineas,
        ));

        $this->lineasCalculadas = array_map(fn (LineaVentaCalculada $l) => [
            'productoVentaId' => $l->productoVentaId,
            'nombreProducto' => $l->nombreProducto,
            'cantidad' => $l->cantidad,
            'precioAplicado' => $l->precioAplicado,
            'tipoPrecio' => $l->tipoPrecio->etiqueta(),
            'subtotal' => $l->subtotal,
            'cantidadDisponible' => $l->cantidadDisponible,
            'alcanza' => $l->alcanza(),
        ], $calculadas);

        $this->total = round(array_sum(array_column($this->lineasCalculadas, 'subtotal')), 2);
    }

    public function guardar(RegistrarVenta $casoDeUso): void
    {
        $this->faltantes = [];

        $reglasCliente = $this->tipoDocumentoCliente !== ''
            ? ['required', 'string', 'max:150']
            : ['nullable'];

        $this->validate([
            'lineas' => ['required', 'array', 'min:1'],
            'numeroDocumentoCliente' => $this->tipoDocumentoCliente !== '' ? ['required', 'string', 'max:20'] : ['nullable'],
            'nombreCliente' => $reglasCliente,
        ], [
            'lineas.required' => 'Agrega al menos un producto a la venta.',
            'lineas.min' => 'Agrega al menos un producto a la venta.',
        ]);

        try {
            $venta = $casoDeUso->ejecutar(
                tipoDocumentoCliente: $this->tipoDocumentoCliente !== '' ? TipoDocumentoCliente::from($this->tipoDocumentoCliente) : null,
                numeroDocumentoCliente: $this->numeroDocumentoCliente !== '' ? $this->numeroDocumentoCliente : null,
                nombreCliente: $this->nombreCliente !== '' ? $this->nombreCliente : null,
                direccionCliente: $this->direccionCliente !== '' ? $this->direccionCliente : null,
                lineas: array_map(
                    fn (array $l) => ['productoVentaId' => $l['productoVentaId'], 'cantidad' => (int) $l['cantidad']],
                    $this->lineas,
                ),
                fecha: now()->toImmutable(),
                usuarioId: (string) Auth::id(),
            );
        } catch (VentaStockInsuficienteException $e) {
            $this->faltantes = array_map(fn (FaltanteProducto $f) => [
                'productoVentaId' => $f->productoVentaId,
                'nombreProducto' => $f->nombreProducto,
                'cantidadNecesaria' => $f->cantidadNecesaria,
                'cantidadDisponible' => $f->cantidadDisponible,
                'cantidadFaltante' => $f->cantidadFaltante(),
            ], $e->faltantes);

            return;
        }

        session()->flash('mensaje', 'Venta registrada correctamente. Total: S/ '.number_format($venta->total, 2));
        $this->redirect(route('ventas.index'), navigate: true);
    }

    /**
     * Se listan TODOS los productos (no solo los CONFIGURADO): los pendientes y los agotados
     * aparecen igual, deshabilitados con su etiqueta — así el usuario ve por qué no puede
     * venderlos, en vez de que el producto simplemente no exista en el selector.
     */
    public function render(CalcularLineasVenta $calcularLineas)
    {
        $productos = ProductoVenta::orderBy('nombre')->get();
        $configurados = $productos->where('estado', 'CONFIGURADO');

        $stockPorProducto = [];
        if ($configurados->isNotEmpty()) {
            $calculadas = $calcularLineas->ejecutar(
                $configurados->map(fn ($p) => ['productoVentaId' => $p->id, 'cantidad' => 1])->values()->all(),
            );
            foreach ($calculadas as $c) {
                $stockPorProducto[$c->productoVentaId] = $c->cantidadDisponible;
            }
        }

        return view('livewire.ventas.formulario', [
            'productos' => $productos,
            'stockPorProducto' => $stockPorProducto,
            'hayProductosVendibles' => $configurados->isNotEmpty(),
            'tiposDocumento' => TipoDocumentoCliente::cases(),
            'umbralClienteVarios' => Venta::UMBRAL_CLIENTE_VARIOS,
        ])->layout('layouts.app', ['title' => 'Nueva venta']);
    }
}
