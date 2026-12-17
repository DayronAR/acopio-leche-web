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
    <h1>EcoLácteos Huata — Reporte de entregas</h1>
    <p class="sub">Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}</p>

    <table>
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Proveedor</th>
                <th>Centro</th>
                <th>Litros</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($entregas as $entrega)
                <tr>
                    <td>{{ $entrega->fecha->format('d/m/Y') }}</td>
                    <td>{{ $entrega->proveedor?->nombre }}</td>
                    <td>{{ $entrega->centroAcopio?->nombre }}</td>
                    <td>{{ number_format($entrega->volumen_litros, 1) }}</td>
                    <td>{{ $entrega->estado_tipo }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Sin entregas en este rango.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
