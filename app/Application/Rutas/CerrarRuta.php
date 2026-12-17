<?php

declare(strict_types=1);

namespace App\Application\Rutas;

use App\Domain\Exceptions\RegistroNoEncontradoException;
use App\Domain\Repositories\RutaAcopioRepositorio;
use App\Domain\RutaAcopio;

/**
 * Cierre de ruta (RF-25, RN-18): una sola descarga consolidada con el volumen total acumulado
 * en el centro de sector al terminar el recorrido.
 */
final readonly class CerrarRuta
{
    public function __construct(
        private RutaAcopioRepositorio $rutas,
    ) {}

    public function ejecutar(string $rutaId, float $volumenDescargadoLitros, \DateTimeImmutable $fechaHoraCierre): RutaAcopio
    {
        $ruta = $this->rutas->buscarPorId($rutaId);

        if ($ruta === null) {
            throw new RegistroNoEncontradoException('la ruta', $rutaId);
        }

        $rutaCerrada = $ruta->conCierre($volumenDescargadoLitros, $fechaHoraCierre);
        $this->rutas->guardar($rutaCerrada);

        return $rutaCerrada;
    }
}
