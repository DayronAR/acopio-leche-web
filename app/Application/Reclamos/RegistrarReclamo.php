<?php

declare(strict_types=1);

namespace App\Application\Reclamos;

use App\Domain\Enums\EstadoReclamo;
use App\Domain\Enums\TipoReclamo;
use App\Domain\Exceptions\ReclamoInvalidoException;
use App\Infrastructure\Persistence\Eloquent\Entrega;
use App\Infrastructure\Persistence\Eloquent\Liquidacion;
use App\Infrastructure\Persistence\Eloquent\Reclamo;

/**
 * Registra el reclamo de un productor sobre una entrega suya (LITROS, CALIDAD, OTRO) o sobre una
 * liquidación suya (PAGO). La justificación es obligatoria; la foto la guarda quien llama (la
 * subida de la app) y llega acá solo como ruta. Idempotente por id: el teléfono lo reintenta si
 * pierde la respuesta, y el segundo envío devuelve el mismo reclamo sin duplicarlo.
 *
 * Trabaja directo sobre Eloquent (como SyncAnalisisController): un reclamo no tiene reglas de
 * dominio propias más allá de estas validaciones de pertenencia.
 */
final class RegistrarReclamo
{
    /** @return array{0: Reclamo, 1: bool} el reclamo y si se creó ahora (false = ya existía) */
    public function ejecutar(
        string $id,
        string $proveedorId,
        string $usuarioId,
        TipoReclamo $tipo,
        ?string $entregaId,
        ?string $liquidacionId,
        ?float $litrosReclamados,
        string $justificacion,
        \DateTimeInterface $fecha,
        ?string $fotoRuta,
    ): array {
        $existente = Reclamo::find($id);
        if ($existente !== null) {
            if ($existente->proveedor_id !== $proveedorId) {
                throw new ReclamoInvalidoException('id', 'Ese reclamo pertenece a otro productor.');
            }

            return [$existente, false];
        }

        if (trim($justificacion) === '') {
            throw new ReclamoInvalidoException('justificacion', 'Explica el motivo del reclamo.');
        }

        $litrosRegistrados = null;

        if ($tipo->esSobreEntrega()) {
            $entrega = $entregaId === null ? null : Entrega::find($entregaId);
            if ($entrega === null || $entrega->proveedor_id !== $proveedorId) {
                throw new ReclamoInvalidoException('entrega_id', 'La entrega no existe o no es tuya.');
            }
            $liquidacionId = null;

            if ($tipo === TipoReclamo::LITROS) {
                if ($litrosReclamados === null || $litrosReclamados <= 0) {
                    throw new ReclamoInvalidoException('litros_reclamados', 'Indica cuántos litros entregaste.');
                }
                $litrosRegistrados = (float) $entrega->volumen_litros;
                if (abs($litrosRegistrados - $litrosReclamados) < 0.005) {
                    throw new ReclamoInvalidoException('litros_reclamados', 'Los litros que indicas son los mismos que ya están registrados.');
                }
            } else {
                $litrosReclamados = null;
            }
        } else {
            $liquidacion = $liquidacionId === null ? null : Liquidacion::find($liquidacionId);
            if ($liquidacion === null || $liquidacion->proveedor_id !== $proveedorId) {
                throw new ReclamoInvalidoException('liquidacion_id', 'La liquidación no existe o no es tuya.');
            }
            $entregaId = null;
            $litrosReclamados = null;
        }

        $yaHayPendiente = Reclamo::where('estado', EstadoReclamo::PENDIENTE->value)
            ->when($entregaId !== null, fn ($q) => $q->where('entrega_id', $entregaId))
            ->when($liquidacionId !== null, fn ($q) => $q->where('liquidacion_id', $liquidacionId))
            ->exists();
        if ($yaHayPendiente) {
            throw new ReclamoInvalidoException(
                $entregaId !== null ? 'entrega_id' : 'liquidacion_id',
                'Ya tienes un reclamo pendiente sobre esto. Espera la respuesta del administrador.',
            );
        }

        $reclamo = new Reclamo;
        $reclamo->forceFill([
            'id' => $id,
            'proveedor_id' => $proveedorId,
            'usuario_id' => $usuarioId,
            'tipo' => $tipo,
            'entrega_id' => $entregaId,
            'liquidacion_id' => $liquidacionId,
            'litros_registrados' => $litrosRegistrados,
            'litros_reclamados' => $litrosReclamados,
            'justificacion' => trim($justificacion),
            'foto_ruta' => $fotoRuta,
            'fecha' => $fecha,
            'estado' => EstadoReclamo::PENDIENTE,
        ])->save();

        return [$reclamo, true];
    }
}
