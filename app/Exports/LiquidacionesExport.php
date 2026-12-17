<?php

declare(strict_types=1);

namespace App\Exports;

use App\Infrastructure\Persistence\Eloquent\Liquidacion;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

final class LiquidacionesExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(
        private readonly \DateTimeImmutable $semanaInicio,
    ) {}

    public function collection(): Collection
    {
        return Liquidacion::with(['proveedor', 'pagos'])
            ->whereDate('semana_inicio', $this->semanaInicio->format('Y-m-d'))
            ->get()
            ->sortBy(fn ($l) => $l->proveedor?->nombre);
    }

    public function headings(): array
    {
        return ['Proveedor', 'Litros aceptados', 'Monto bruto', 'Monto final', 'Sanción pendiente', 'Fecha de pago', 'Estado'];
    }

    public function map($liquidacion): array
    {
        return [
            $liquidacion->proveedor?->nombre,
            $liquidacion->litros_aceptados,
            $liquidacion->monto_bruto,
            $liquidacion->monto_final,
            $liquidacion->tiene_sancion_pendiente_de_monto ? 'Sí' : 'No',
            $liquidacion->fecha_pago->format('d/m/Y'),
            $liquidacion->pagos->isNotEmpty() ? 'Pagado' : 'Pendiente',
        ];
    }
}
