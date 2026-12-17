<?php
/**
 * EXTENSIÓN PROPUESTA (Fase 4, pendiente de validar con el interesado): comprobante interno de
 * una Venta — NO es un comprobante tributario electrónico (sin integración SUNAT), de ahí la
 * leyenda obligatoria visible abajo. Datos del emisor desde config('comprobantes.emisor'): si
 * falta alguno, se muestra el aviso de pendiente en vez de inventar un valor (nunca un RUC o
 * dirección de ejemplo). Fuente: sans-serif (DejaVu Sans, la que trae dompdf por defecto) — mismo
 * criterio que resources/views/reportes/pdf/*.blade.php, sin fuentes embebidas (Nunito/Inter
 * exigirían empaquetar archivos .ttf y registrar el font-cache de dompdf, frágil para un
 * documento interno que no necesita identidad de marca perfecta).
 */
$emisorPendiente = blank($emisorRazonSocial) || blank($emisorRuc) || blank($emisorDireccion);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #0F3D2E; background: #F7FAF8; }
        .leyenda { text-align: center; font-size: 9px; font-weight: bold; color: #B3402F; letter-spacing: 0.3px; margin-bottom: 10px; }
        .encabezado { width: 100%; margin-bottom: 10px; }
        .encabezado td { vertical-align: top; }
        .marca-nombre { font-size: 16px; font-weight: bold; color: #0F3D2E; margin: 0; }
        .marca-sub { font-size: 10px; color: #2E7D5B; margin: 2px 0 0; }
        .caja-comprobante { border: 2px solid #0F3D2E; border-radius: 4px; padding: 8px 12px; text-align: center; float: right; width: 160px; }
        .caja-comprobante .tipo { font-size: 11px; font-weight: bold; text-transform: uppercase; color: #0F3D2E; margin: 0; }
        .caja-comprobante .numero { font-size: 14px; font-weight: bold; margin: 4px 0 0; }
        .caja-comprobante .fecha { font-size: 9px; color: #2E7D5B; margin: 4px 0 0; }
        .aviso-emisor { background: #F5A623; color: #0F3D2E; font-weight: bold; text-align: center; padding: 6px; margin-bottom: 10px; border-radius: 4px; }
        .datos-emisor { font-size: 10px; color: #2E7D5B; margin-bottom: 14px; }
        .sello-anulada { border: 2px solid #B3402F; background: #fdf3f3; color: #B3402F; padding: 8px 12px; margin-bottom: 14px; border-radius: 4px; }
        .sello-anulada .titulo { font-size: 13px; font-weight: bold; text-transform: uppercase; margin: 0 0 4px; }
        .bloque-cliente { background: #E8F1EC; padding: 8px 12px; margin-bottom: 14px; border-radius: 4px; }
        .bloque-cliente p { margin: 0 0 2px; }
        table.lineas { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.lineas th { background: #0F3D2E; color: #fff; text-align: left; padding: 6px 8px; font-size: 10px; text-transform: uppercase; }
        table.lineas td { padding: 6px 8px; border-bottom: 1px solid #E8F1EC; }
        table.lineas td.num, table.lineas th.num { text-align: right; }
        table.resumen { width: 260px; float: right; border-collapse: collapse; }
        table.resumen td { padding: 4px 8px; font-size: 11px; }
        table.resumen td.label { color: #2E7D5B; }
        table.resumen td.valor { text-align: right; }
        table.resumen tr.total td { border-top: 2px solid #0F3D2E; font-weight: bold; font-size: 13px; color: #0F3D2E; }
        .clear { clear: both; }
        .pie { margin-top: 30px; font-size: 8px; color: #2E7D5B; text-align: center; }
    </style>
</head>
<body>
    <p class="leyenda">DOCUMENTO INTERNO — NO VÁLIDO COMO COMPROBANTE TRIBUTARIO</p>

    <table class="encabezado">
        <tr>
            <td style="width: 60%;">
                <img src="{{ public_path('images/logo.png') }}" style="height: 40px; width: auto;">
                <p class="marca-nombre">EcoLácteos Huata</p>
                <p class="marca-sub">Sistema de Acopio de Leche</p>
            </td>
            <td style="width: 40%;">
                <div class="caja-comprobante">
                    <p class="tipo">{{ $venta->tipo_comprobante->etiqueta() }}</p>
                    <p class="numero">{{ $venta->serie }}-{{ str_pad((string) $venta->correlativo, 6, '0', STR_PAD_LEFT) }}</p>
                    <p class="fecha">{{ $venta->fecha->format('d/m/Y H:i') }}</p>
                </div>
            </td>
        </tr>
    </table>
    <div class="clear"></div>

    @if ($emisorPendiente)
        <p class="aviso-emisor">DATOS DEL EMISOR PENDIENTES DE CONFIGURAR</p>
    @else
        <div class="datos-emisor">
            <strong>{{ $emisorRazonSocial }}</strong><br>
            RUC {{ $emisorRuc }} — {{ $emisorDireccion }}
        </div>
    @endif

    @if ($venta->anulada)
        <div class="sello-anulada">
            <p class="titulo">ANULADA</p>
            <p>Motivo: {{ $venta->motivo_anulacion }}</p>
            <p>Anulada por {{ $venta->usuarioAnulacion?->nombre_completo ?? '—' }} el {{ $venta->fecha_anulacion?->format('d/m/Y H:i') }}</p>
        </div>
    @endif

    <div class="bloque-cliente">
        @if ($venta->tipo_documento_cliente === null)
            <p><strong>Cliente varios</strong></p>
        @else
            <p><strong>{{ $venta->nombre_cliente }}</strong></p>
            <p>{{ $venta->tipo_documento_cliente->etiqueta() }} {{ $venta->numero_documento_cliente }}</p>
            @if ($venta->direccion_cliente)
                <p>{{ $venta->direccion_cliente }}</p>
            @endif
        @endif
    </div>

    <table class="lineas">
        <thead>
            <tr>
                <th>Producto</th>
                <th class="num">Cantidad</th>
                <th class="num">P. Unit.</th>
                <th class="num">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($venta->lineas as $linea)
                <tr>
                    <td>{{ $linea->productoVenta?->nombre }}</td>
                    <td class="num">{{ $linea->cantidad }}</td>
                    <td class="num">S/ {{ number_format($linea->precio_aplicado, 2) }}</td>
                    <td class="num">S/ {{ number_format($linea->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="resumen">
        <tr>
            <td class="label">Op. gravada</td>
            <td class="valor">S/ {{ number_format($resumen->operacionGravada, 2) }}</td>
        </tr>
        <tr>
            <td class="label">Op. exonerada</td>
            <td class="valor">S/ {{ number_format($resumen->operacionExonerada, 2) }}</td>
        </tr>
        <tr>
            <td class="label">IGV{{ $resumen->tasaGravadaAplicada !== null ? ' ('.number_format($resumen->tasaGravadaAplicada, 0).'%)' : '' }}</td>
            <td class="valor">S/ {{ number_format($resumen->igv, 2) }}</td>
        </tr>
        <tr class="total">
            <td>Total</td>
            <td class="valor">S/ {{ number_format($resumen->total, 2) }}</td>
        </tr>
    </table>
    <div class="clear"></div>

    <p class="pie">
        Registrado por {{ $venta->usuario?->nombre_completo ?? '—' }} — Generado el {{ now()->format('d/m/Y H:i') }}<br>
        DOCUMENTO INTERNO — NO VÁLIDO COMO COMPROBANTE TRIBUTARIO
    </p>
</body>
</html>
