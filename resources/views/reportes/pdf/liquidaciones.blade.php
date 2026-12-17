<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 11px; color: #171A17; }
        h1 { font-size: 16px; color: #1B6B4A; margin-bottom: 2px; }
        p.sub { color: #6B7069; margin-top: 0; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #E2DED4; text-align: left; padding: 6px 8px; font-size: 10px; text-transform: uppercase; }
        td { padding: 6px 8px; border-bottom: 1px solid #E2DED4; }
    </style>
</head>
<body>
    <h1>EcoLácteos Huata — Liquidaciones semanales</h1>
    <p class="sub">Semana {{ $inicio->format('d/m/Y') }} – {{ $fin->format('d/m/Y') }}</p>

    <table>
        <thead>
            <tr>
                <th>Proveedor</th>
                <th>Litros</th>
                <th>Monto final</th>
                <th>Sanción pendiente</th>
                <th>Fecha de pago</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($liquidaciones as $liquidacion)
                <tr>
                    <td>{{ $liquidacion->proveedor?->nombre }}</td>
                    <td>{{ number_format($liquidacion->litros_aceptados, 1) }}</td>
                    <td>S/ {{ number_format($liquidacion->monto_final, 2) }}</td>
                    <td>{{ $liquidacion->tiene_sancion_pendiente_de_monto ? 'Sí' : 'No' }}</td>
                    <td>{{ $liquidacion->fecha_pago->format('d/m/Y') }}</td>
                    <td>{{ $liquidacion->pagos->isNotEmpty() ? 'Pagado' : 'Pendiente' }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Sin liquidaciones en esta semana.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
