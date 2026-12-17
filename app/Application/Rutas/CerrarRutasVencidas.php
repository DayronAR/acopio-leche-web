<?php

declare(strict_types=1);

namespace App\Application\Rutas;

use App\Domain\Repositories\RutaAcopioRepositorio;
use App\Infrastructure\Persistence\Eloquent\Entrega;

/**
 * Cierra solas las rutas de días anteriores que quedaron "en curso" — decisión del usuario: con
 * la regla de una ruta por día, una ruta vieja abierta no tiene sentido. El volumen descargado es
 * la suma de lo recogido en esa ruta (entregas aceptadas de sus proveedores ese día con ese
 * acopiador) y la hora de cierre, el final de ese día. Se llama al abrir Rutas, al bajar datos
 * a la app y al guardar una ruta, así no hace falta configurar un cron en el hosting.
 */
final readonly class CerrarRutasVencidas
{
    public function __construct(
        private RutaAcopioRepositorio $rutas,
        private CerrarRuta $cerrarRuta,
    ) {}

    /** @return int cuántas cerró */
    public function ejecutar(\DateTimeImmutable $hoy): int
    {
        $cerradas = 0;
        foreach ($this->rutas->listarEnCursoAntesDe($hoy) as $ruta) {
            $litros = (float) Entrega::whereDate('fecha', $ruta->fecha->format('Y-m-d'))
                ->where('acopiador_id', $ruta->acopiadorId)
                ->whereIn('proveedor_id', array_map(fn ($p) => $p->proveedorId, $ruta->paradas))
                ->whereIn('estado_tipo', ['Aceptada', 'EnTransitoAPlanta', 'Liquidada'])
                ->sum('volumen_litros');

            $this->cerrarRuta->ejecutar($ruta->id, round($litros, 2), $ruta->fecha->setTime(23, 59));
            $cerradas++;
        }

        return $cerradas;
    }
}
