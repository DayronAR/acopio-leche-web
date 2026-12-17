<?php

declare(strict_types=1);

namespace App\Application\Calidad;

use App\Application\Proveedores\CambiarEstadoProveedor;
use App\Domain\AnalisisCalidad;
use App\Domain\Enums\CriterioAnalisis;
use App\Domain\Enums\MotivoRechazo;
use App\Domain\Enums\OrigenDatoAnalisis;
use App\Domain\EstadoEntrega\Aceptada;
use App\Domain\EstadoEntrega\EnTransitoAPlanta;
use App\Domain\EstadoEntrega\Liquidada;
use App\Domain\EstadoEntrega\Rechazada;
use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\LecturaCalidad;
use App\Domain\Repositories\AnalisisCalidadRepositorio;
use App\Domain\Repositories\EntregaRepositorio;
use App\Domain\Repositories\RangoCalidadRepositorio;
use App\Domain\Repositories\SancionAplicadaRepositorio;
use App\Domain\ResultadoAnalisis\Adulterada;
use App\Domain\ResultadoAnalisis\FueraDeRango;
use App\Domain\ResultadoAnalisis\Normal;
use App\Domain\ResultadoSancion\ReducirPrecioSemanal;
use App\Domain\ResultadoSancion\RetirarInmediato;
use App\Domain\ResultadoSancion\RetirarYMultar;
use App\Domain\SancionAplicada\ReduccionPrecioSemanal;
use App\Domain\SancionAplicada\RetiroPorAdulteracion;
use App\Domain\Services\CicloSemanal;
use App\Domain\Services\EvaluadorCalidad;
use App\Domain\Services\MotorSanciones;
use Illuminate\Support\Str;

/**
 * Registra el análisis de calidad de una entrega y aplica sus consecuencias (RF-04/RF-05,
 * RF-13, RF-19): rechazo automático sin aprobación humana, y si hay adulteración, la sanción
 * escalonada correspondiente (RN-10/RN-11/RN-12). Orquesta EvaluadorCalidad + MotorSanciones,
 * que por sí solos son puro cálculo sin efectos secundarios.
 *
 * Nota: el motivo ACIDEZ_FUERA_DE_RANGO no es una sanción económica (genera capacitación
 * correctiva según la Parte A), pero como el LactoScan real no mide acidez, este camino es
 * inalcanzable en la práctica — no se implementa la entidad CapacitacionCorrectiva todavía
 * porque no hay ninguna pantalla que la use aún.
 */
final readonly class RegistrarAnalisisCalidad
{
    public function __construct(
        private EntregaRepositorio $entregas,
        private RangoCalidadRepositorio $rangos,
        private AnalisisCalidadRepositorio $analisisRepositorio,
        private SancionAplicadaRepositorio $sanciones,
        private CambiarEstadoProveedor $cambiarEstadoProveedor,
        private EvaluadorCalidad $evaluador,
        private MotorSanciones $motorSanciones,
    ) {}

    public function ejecutar(
        string $entregaId,
        string $tecnicoId,
        \DateTimeImmutable $fecha,
        LecturaCalidad $lectura,
        CriterioAnalisis $criterioSeleccion = CriterioAnalisis::ALEATORIO,
        OrigenDatoAnalisis $origenDato = OrigenDatoAnalisis::INGRESO_MANUAL,
        bool $firmaProductorPresente = true,
        ?string $id = null,
    ): ResultadoRegistroAnalisis {
        $entrega = $this->entregas->buscarPorId($entregaId);

        if ($entrega === null) {
            throw new RegistroNoEncontradoException('la entrega', $entregaId);
        }

        $rangosPorParametro = collect($this->rangos->listarTodos())
            ->keyBy(fn ($r) => $r->parametro->value)
            ->all();

        $resultado = $this->evaluador->evaluar($lectura, $rangosPorParametro);

        $analisis = new AnalisisCalidad(
            // La app móvil manda su propio id para que reenviar el mismo análisis no lo duplique.
            id: $id ?? (string) Str::uuid(),
            entregaId: $entregaId,
            tecnicoId: $tecnicoId,
            fecha: $fecha,
            resultado: $resultado,
            criterioSeleccion: $criterioSeleccion,
            origenDato: $origenDato,
            firmaProductorPresente: $firmaProductorPresente,
        );
        $this->analisisRepositorio->guardar($analisis);

        // RN-20: una entrega EnTransitoAPlanta/Liquidada ya está consolidada en oficina. El
        // análisis queda registrado como evidencia, pero no cambia su estado ni aplica sanción —
        // mismo criterio que RegistrarAnalisisViewModel en la app.
        if ($entrega->estado instanceof EnTransitoAPlanta || $entrega->estado instanceof Liquidada) {
            return new ResultadoRegistroAnalisis($analisis, $entrega);
        }

        $nuevoEstado = match (true) {
            $resultado instanceof Normal => new Aceptada(),
            $resultado instanceof FueraDeRango => new Rechazada($resultado->motivo),
            $resultado instanceof Adulterada => $this->aplicarSancionPorAdulteracion($entrega->proveedorId, $fecha, $resultado->porcentajeAgua),
            default => throw new \LogicException('ResultadoAnalisis no manejado: '.$resultado::class),
        };

        $entregaActualizada = $entrega->conEstado($nuevoEstado);
        $this->entregas->guardar($entregaActualizada);

        return new ResultadoRegistroAnalisis($analisis, $entregaActualizada);
    }

    private function aplicarSancionPorAdulteracion(string $proveedorId, \DateTimeImmutable $fecha, float $porcentajeAgua): Aceptada|Rechazada
    {
        $numeroPrevias = $this->sanciones->contarAdulteracionesPrevias($proveedorId);
        $decision = $this->motorSanciones->evaluarAdulteracion($proveedorId, $porcentajeAgua, $numeroPrevias);

        return match (true) {
            $decision instanceof ReducirPrecioSemanal => $this->registrarReduccionYAceptar($proveedorId, $fecha),
            $decision instanceof RetirarYMultar => $this->registrarRetiroYRechazar($proveedorId, $fecha, $decision->montoMulta),
            $decision instanceof RetirarInmediato => $this->registrarRetiroYRechazar($proveedorId, $fecha, 0.0),
            default => throw new \LogicException('ResultadoSancion no manejado: '.$decision::class),
        };
    }

    private function registrarReduccionYAceptar(string $proveedorId, \DateTimeImmutable $fecha): Aceptada
    {
        $this->sanciones->guardar(new ReduccionPrecioSemanal(
            id: (string) Str::uuid(),
            proveedorId: $proveedorId,
            fecha: $fecha,
            semanaInicio: CicloSemanal::inicioDeSemana($fecha),
        ));

        return new Aceptada();
    }

    private function registrarRetiroYRechazar(string $proveedorId, \DateTimeImmutable $fecha, float $montoMulta): Rechazada
    {
        $this->sanciones->guardar(new RetiroPorAdulteracion(
            id: (string) Str::uuid(),
            proveedorId: $proveedorId,
            fecha: $fecha,
            montoMulta: $montoMulta,
        ));

        $this->cambiarEstadoProveedor->ejecutar($proveedorId, activo: false);

        return new Rechazada(MotivoRechazo::ADULTERACION_DETECTADA);
    }
}
