<?php

declare(strict_types=1);

namespace App\Exports;

use App\Infrastructure\Persistence\Eloquent\Entrega;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

final class EntregasExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(
        private readonly \DateTimeImmutable $desde,
        private readonly \DateTimeImmutable $hasta,
    ) {}

    public function collection(): Collection
    {
        return Entrega::with(['proveedor', 'acopiador', 'centroAcopio'])
            ->whereDate('fecha', '>=', $this->desde->format('Y-m-d'))
            ->whereDate('fecha', '<=', $this->hasta->format('Y-m-d'))
            ->orderBy('fecha')
            ->get();
    }

    public function headings(): array
    {
        return ['Fecha', 'Turno', 'Proveedor', 'Acopiador', 'Centro', 'Litros', 'Estado', 'Motivo de rechazo'];
    }

    public function map($entrega): array
    {
        return [
            $entrega->fecha->format('d/m/Y'),
            $entrega->turno->value,
            $entrega->proveedor?->nombre,
            $entrega->acopiador?->nombre,
            $entrega->centroAcopio?->nombre,
            $entrega->volumen_litros,
            $entrega->estado_tipo,
            $entrega->estado_motivo_rechazo,
        ];
    }
}
