<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Datos del emisor (Fase 4 — Comprobantes internos)
    |--------------------------------------------------------------------------
    |
    | El emisor es la Municipalidad de Huata, no una cooperativa. Estos valores NO tienen un
    | valor de ejemplo por defecto a propósito: si alguno queda vacío, el comprobante debe
    | mostrar un aviso visible de "datos del emisor pendientes de configurar" en vez de inventar
    | un RUC o dirección — ver resources/views/ventas/pdf/comprobante.blade.php.
    |
    */
    'emisor' => [
        'razon_social' => env('COMPROBANTE_EMISOR_RAZON_SOCIAL'),
        'ruc' => env('COMPROBANTE_EMISOR_RUC'),
        'direccion' => env('COMPROBANTE_EMISOR_DIRECCION'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Tasa de IGV vigente
    |--------------------------------------------------------------------------
    |
    | Tasa vigente en Perú (18%). Cambiarla aquí solo afecta a las ventas registradas DESPUÉS del
    | cambio: cada línea de venta congela la tasa que estaba vigente al momento de vender (ver
    | App\Domain\VentaLinea::$tasaIgv), así que un comprobante ya emitido nunca se recalcula.
    |
    */
    'tasa_igv' => (float) env('COMPROBANTE_TASA_IGV', 18.0),

];
