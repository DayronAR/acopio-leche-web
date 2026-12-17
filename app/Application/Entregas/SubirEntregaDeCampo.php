<?php

declare(strict_types=1);

namespace App\Application\Entregas;

use App\Domain\Entrega;
use App\Domain\EstadoEntrega\Aceptada;
use App\Domain\EstadoEntrega\Cancelada;
use App\Domain\EstadoEntrega\EnTransitoAPlanta;
use App\Domain\EstadoEntrega\EstadoEntrega;
use App\Domain\EstadoEntrega\Liquidada;
use App\Domain\EstadoEntrega\Pendiente;
use App\Domain\Exceptions\EntregaYaRegistradaEnElDiaException;
use App\Domain\Repositories\EntregaRepositorio;
use Illuminate\Support\Facades\DB;

/**
 * Subida idempotente de una entrega registrada en campo por la app móvil (RF-26, RN-20;
 * docs/api-contrato.md, Fase 4). Upsert por id: la primera vez la crea, las siguientes la
 * actualizan — reenviar la misma entrega no duplica nada.
 *
 * La app es la que captura la entrega, pero NO es dueña de todo su ciclo de vida. Dos casos en
 * los que lo que llega NO se aplica y se conserva lo que el servidor ya tiene:
 * - el servidor ya la movió a un estado que solo decide oficina (EnTransitoAPlanta, Liquidada):
 *   una liquidación ya generada no puede deshacerse porque un celular reenvíe una copia vieja;
 * - llega como Pendiente pero el servidor ya la tiene en un estado posterior: es un reintento
 *   atrasado (la respuesta del primer envío se perdió), nunca una corrección.
 * En ambos casos el resultado no es un error: la app recibe el estado vigente y deja de reenviar.
 *
 * Aceptación al recibir (decisión de negocio): una entrega que llega Pendiente se guarda
 * Aceptada. El panel web no tiene dónde registrar un análisis de calidad, así que una entrega
 * Pendiente no tendría forma de pasar a Aceptada y nunca entraría a una liquidación (que solo
 * cuenta Aceptadas). El control de calidad ocurre en campo: si la app registra un análisis fuera
 * de rango, vuelve a subir la entrega como Rechazada y ese cambio sí se aplica.
 */
final readonly class SubirEntregaDeCampo
{
    public function __construct(
        private EntregaRepositorio $entregas,
    ) {}

    public function ejecutar(Entrega $entrante): ResultadoSubidaEntrega
    {
        return DB::transaction(function () use ($entrante) {
            $existente = $this->entregas->buscarPorId($entrante->id);

            if ($existente !== null && ! $this->admiteCambioDesdeCampo($existente->estado, $entrante->estado)) {
                return new ResultadoSubidaEntrega($existente, aplicada: false);
            }

            // RN-04 en el servidor: solo al crear una entrega nueva (reenviar o corregir una que ya
            // existe no se bloquea, aunque de antes haya quedado otra del mismo día).
            if ($existente === null
                && ! $entrante->estado instanceof Cancelada
                && $this->entregas->existeEntregaVigenteDelDia($entrante->proveedorId, $entrante->fecha, $entrante->id)) {
                throw new EntregaYaRegistradaEnElDiaException($entrante->fecha->format('d/m/Y'));
            }

            $aGuardar = $entrante->estado instanceof Pendiente
                ? $entrante->conEstado(new Aceptada)
                : $entrante;

            $this->entregas->guardar($aGuardar);

            return new ResultadoSubidaEntrega($aGuardar, aplicada: true);
        });
    }

    private function admiteCambioDesdeCampo(EstadoEntrega $actual, EstadoEntrega $entrante): bool
    {
        if ($actual instanceof EnTransitoAPlanta || $actual instanceof Liquidada) {
            return false;
        }

        return ! ($entrante instanceof Pendiente && ! $actual instanceof Pendiente);
    }
}
