<?php

declare(strict_types=1);

namespace App\Domain\Kardex;

/**
 * Kardex valorizado por costo promedio ponderado (método de SUNAT para inventario permanente),
 * calculado recorriendo TODOS los movimientos del artículo en orden: así el saldo inicial de un
 * rango es el real y no cero. Fórmula pura, sin I/O, con bcmath (nunca `*` o `/` de float).
 *
 * - Entrada: al costo que trae (compra, producción), al de la salida que revierte, o si no trae
 *   ninguno (ajuste, devolución) al promedio del momento.
 * - Salida: al promedio del momento, salvo que revierta una entrada (anular una compra o una
 *   producción saca las unidades al costo con que entraron).
 * - Sin saldo, el promedio es el último conocido o, si nunca hubo, $costoReferencia (el precio
 *   registrado del insumo o el costo de producción del producto).
 */
final class KardexValorizado
{
    private const ESCALA = 10;

    /** @var list<LineaKardex> */
    public readonly array $lineas;

    public readonly float $saldoInicialCantidad;

    public readonly float $saldoInicialCostoUnitario;

    public readonly float $saldoInicialTotal;

    public readonly float $totalEntradasCantidad;

    public readonly float $totalEntradas;

    public readonly float $totalSalidasCantidad;

    public readonly float $totalSalidas;

    public readonly float $saldoFinalCantidad;

    public readonly float $saldoFinalCostoUnitario;

    public readonly float $saldoFinalTotal;

    /** @param list<MovimientoKardex> $movimientos ya ordenados por fecha */
    public function __construct(array $movimientos, ?\DateTimeImmutable $desde, ?\DateTimeImmutable $hasta, float $costoReferencia)
    {
        $cantidad = '0';
        $valor = '0';
        $promedio = (string) $costoReferencia;
        $costosGuardados = [];
        $inicial = null;
        $lineas = [];
        $entradasCantidad = $entradasValor = $salidasCantidad = $salidasValor = '0';

        foreach ($movimientos as $m) {
            if ($hasta !== null && $m->fecha > $hasta) {
                break;
            }

            $enRango = $desde === null || $m->fecha >= $desde;
            if ($enRango && $inicial === null) {
                $inicial = [$cantidad, $promedio, $valor];
            }

            $movCantidad = (string) $m->cantidad;
            $costo = $m->costoUnitario !== null
                ? (string) $m->costoUnitario
                : ($m->usaCostoDe !== null && isset($costosGuardados[$m->usaCostoDe]) ? $costosGuardados[$m->usaCostoDe] : $promedio);
            $total = bcmul($movCantidad, $costo, self::ESCALA);

            if ($m->esEntrada) {
                $cantidad = bcadd($cantidad, $movCantidad, self::ESCALA);
                $valor = bcadd($valor, $total, self::ESCALA);
            } else {
                $cantidad = bcsub($cantidad, $movCantidad, self::ESCALA);
                $valor = bcsub($valor, $total, self::ESCALA);
            }

            if ($m->registraCostoComo !== null) {
                $costosGuardados[$m->registraCostoComo] = $costo;
            }

            if (bccomp($cantidad, '0', 6) > 0) {
                $promedio = bcdiv($valor, $cantidad, self::ESCALA);
            } else {
                // Sin unidades no queda valor: se descarta el residuo de redondeo.
                $valor = bccomp($cantidad, '0', 6) === 0 ? '0' : bcmul($cantidad, $promedio, self::ESCALA);
            }

            if (! $enRango) {
                continue;
            }

            if ($m->esEntrada) {
                $entradasCantidad = bcadd($entradasCantidad, $movCantidad, self::ESCALA);
                $entradasValor = bcadd($entradasValor, $total, self::ESCALA);
            } else {
                $salidasCantidad = bcadd($salidasCantidad, $movCantidad, self::ESCALA);
                $salidasValor = bcadd($salidasValor, $total, self::ESCALA);
            }

            $lineas[] = new LineaKardex(
                fecha: $m->fecha,
                concepto: $m->concepto,
                referencia: $m->referencia,
                entradaCantidad: $m->esEntrada ? $m->cantidad : 0.0,
                entradaCostoUnitario: $m->esEntrada ? self::r($costo, 4) : 0.0,
                entradaTotal: $m->esEntrada ? self::r($total, 2) : 0.0,
                salidaCantidad: $m->esEntrada ? 0.0 : $m->cantidad,
                salidaCostoUnitario: $m->esEntrada ? 0.0 : self::r($costo, 4),
                salidaTotal: $m->esEntrada ? 0.0 : self::r($total, 2),
                saldoCantidad: self::r($cantidad, 4),
                saldoCostoUnitario: self::r($promedio, 4),
                saldoTotal: self::r($valor, 2),
            );
        }

        $inicial ??= [$cantidad, $promedio, $valor];

        $this->lineas = $lineas;
        $this->saldoInicialCantidad = self::r($inicial[0], 4);
        $this->saldoInicialCostoUnitario = self::r($inicial[1], 4);
        $this->saldoInicialTotal = self::r($inicial[2], 2);
        $this->totalEntradasCantidad = self::r($entradasCantidad, 4);
        $this->totalEntradas = self::r($entradasValor, 2);
        $this->totalSalidasCantidad = self::r($salidasCantidad, 4);
        $this->totalSalidas = self::r($salidasValor, 2);
        $this->saldoFinalCantidad = self::r($cantidad, 4);
        $this->saldoFinalCostoUnitario = self::r($promedio, 4);
        $this->saldoFinalTotal = self::r($valor, 2);
    }

    private static function r(string $numero, int $decimales): float
    {
        return round((float) $numero, $decimales);
    }
}
