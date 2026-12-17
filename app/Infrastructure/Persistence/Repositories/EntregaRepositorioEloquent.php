<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Entrega as EntregaDominio;
use App\Domain\Enums\MotivoRechazo;
use App\Domain\EstadoEntrega\Aceptada;
use App\Domain\EstadoEntrega\Cancelada;
use App\Domain\EstadoEntrega\EnTransitoAPlanta;
use App\Domain\EstadoEntrega\EstadoEntrega;
use App\Domain\EstadoEntrega\Liquidada;
use App\Domain\EstadoEntrega\NoRecogida;
use App\Domain\EstadoEntrega\Pendiente;
use App\Domain\EstadoEntrega\Rechazada;
use App\Domain\Repositories\EntregaRepositorio;
use App\Infrastructure\Persistence\Eloquent\Entrega as EntregaEloquent;

final class EntregaRepositorioEloquent implements EntregaRepositorio
{
    public function guardar(EntregaDominio $entrega): void
    {
        $modelo = EntregaEloquent::find($entrega->id) ?? new EntregaEloquent;

        $modelo->id = $entrega->id;
        $modelo->proveedor_id = $entrega->proveedorId;
        $modelo->acopiador_id = $entrega->acopiadorId;
        $modelo->centro_acopio_id = $entrega->centroAcopioId;
        $modelo->fecha = $entrega->fecha;
        $modelo->turno = $entrega->turno;
        $modelo->volumen_litros = $entrega->volumenLitros;
        $modelo->cantidad_porongos = $entrega->cantidadPorongos;
        $modelo->volumen_planta_litros = $entrega->volumenPlantaLitros;

        $this->aplanarEstado($modelo, $entrega->estado);

        $modelo->save();
    }

    public function buscarPorId(string $id): ?EntregaDominio
    {
        $modelo = EntregaEloquent::find($id);

        return $modelo === null ? null : $this->aDominio($modelo);
    }

    public function listarAceptadasEnRango(string $proveedorId, \DateTimeImmutable $desde, \DateTimeImmutable $hasta): array
    {
        return EntregaEloquent::where('proveedor_id', $proveedorId)
            ->whereIn('estado_tipo', ['Aceptada', 'EnTransitoAPlanta', 'Liquidada'])
            ->whereDate('fecha', '>=', $desde->format('Y-m-d'))
            ->whereDate('fecha', '<=', $hasta->format('Y-m-d'))
            ->orderBy('fecha')
            ->get()
            ->map(fn (EntregaEloquent $m) => $this->aDominio($m))
            ->all();
    }

    public function existeEntregaVigenteDelDia(string $proveedorId, \DateTimeImmutable $fecha, string $excluirId): bool
    {
        return EntregaEloquent::where('proveedor_id', $proveedorId)
            ->whereDate('fecha', $fecha->format('Y-m-d'))
            ->where('id', '!=', $excluirId)
            ->where('estado_tipo', '!=', 'Cancelada')
            ->exists();
    }

    public function listarProveedorIdsConEntregasAceptadasEnRango(\DateTimeImmutable $desde, \DateTimeImmutable $hasta): array
    {
        return EntregaEloquent::whereIn('estado_tipo', ['Aceptada', 'EnTransitoAPlanta', 'Liquidada'])
            ->whereDate('fecha', '>=', $desde->format('Y-m-d'))
            ->whereDate('fecha', '<=', $hasta->format('Y-m-d'))
            ->distinct()
            ->pluck('proveedor_id')
            ->all();
    }

    private function aplanarEstado(EntregaEloquent $modelo, EstadoEntrega $estado): void
    {
        $modelo->estado_tipo = match (true) {
            $estado instanceof Pendiente => 'Pendiente',
            $estado instanceof Aceptada => 'Aceptada',
            $estado instanceof Rechazada => 'Rechazada',
            $estado instanceof NoRecogida => 'NoRecogida',
            $estado instanceof EnTransitoAPlanta => 'EnTransitoAPlanta',
            $estado instanceof Liquidada => 'Liquidada',
            $estado instanceof Cancelada => 'Cancelada',
            default => throw new \LogicException('EstadoEntrega no manejado: '.$estado::class),
        };

        $modelo->estado_motivo_rechazo = $estado instanceof Rechazada ? $estado->motivo->value : null;
        $modelo->estado_motivo_no_recogida = $estado instanceof NoRecogida ? $estado->motivo : null;
        $modelo->estado_transportista_id = $estado instanceof EnTransitoAPlanta ? $estado->transportistaId : null;
        $modelo->estado_hora_salida = $estado instanceof EnTransitoAPlanta ? $estado->horaSalida : null;
        $modelo->estado_liquidacion_id = $estado instanceof Liquidada ? $estado->liquidacionId : null;
        $modelo->estado_cancelacion_motivo = $estado instanceof Cancelada ? $estado->motivo : null;
        $modelo->estado_cancelacion_por = $estado instanceof Cancelada ? $estado->canceladaPor : null;
        $modelo->estado_cancelacion_fecha_hora = $estado instanceof Cancelada ? $estado->fechaHora : null;
    }

    private function desaplanarEstado(EntregaEloquent $modelo): EstadoEntrega
    {
        return match ($modelo->estado_tipo) {
            'Pendiente' => new Pendiente,
            'Aceptada' => new Aceptada,
            'Rechazada' => new Rechazada(MotivoRechazo::from($modelo->estado_motivo_rechazo)),
            'NoRecogida' => new NoRecogida($modelo->estado_motivo_no_recogida),
            'EnTransitoAPlanta' => new EnTransitoAPlanta($modelo->estado_transportista_id, $modelo->estado_hora_salida->toDateTimeImmutable()),
            'Liquidada' => new Liquidada($modelo->estado_liquidacion_id),
            'Cancelada' => new Cancelada($modelo->estado_cancelacion_motivo, $modelo->estado_cancelacion_por, $modelo->estado_cancelacion_fecha_hora->toDateTimeImmutable()),
            default => throw new \LogicException("estado_tipo desconocido: {$modelo->estado_tipo}"),
        };
    }

    private function aDominio(EntregaEloquent $modelo): EntregaDominio
    {
        return new EntregaDominio(
            id: $modelo->id,
            proveedorId: $modelo->proveedor_id,
            acopiadorId: $modelo->acopiador_id,
            centroAcopioId: $modelo->centro_acopio_id,
            fecha: $modelo->fecha->toDateTimeImmutable(),
            turno: $modelo->turno,
            volumenLitros: (float) $modelo->volumen_litros,
            estado: $this->desaplanarEstado($modelo),
            cantidadPorongos: $modelo->cantidad_porongos,
            volumenPlantaLitros: $modelo->volumen_planta_litros !== null ? (float) $modelo->volumen_planta_litros : null,
        );
    }
}
