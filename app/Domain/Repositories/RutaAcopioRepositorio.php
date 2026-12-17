<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\RutaAcopio;
use App\Domain\ValueObjects\OcupacionProveedorRuta;

interface RutaAcopioRepositorio
{
    /** Guarda la ruta y reemplaza por completo su lista de paradas. */
    public function guardar(RutaAcopio $ruta): void;

    public function buscarPorId(string $id): ?RutaAcopio;

    /** @return list<RutaAcopio> */
    public function listarTodas(): array;

    /**
     * Regla confirmada por el usuario (reemplaza la variante anterior "por fecha" de la Fase 1,
     * que permitía el mismo proveedor en rutas de fechas distintas — bug reportado en
     * producción): un proveedor activo solo puede estar en UNA ruta EN_CURSO a la vez, sin
     * importar la fecha ni el acopiador. De $proveedorIds, cuáles ya están en OTRA ruta EN_CURSO
     * (excluyendo $excluirRutaId, para poder guardar/editar la misma ruta sin toparse consigo
     * misma). La única forma de cambiar a un proveedor de ruta es MoverProveedorEntreRutas.
     *
     * Con $fecha, también cuenta como ocupado el proveedor que ya está en otra ruta de ESA fecha
     * aunque esté FINALIZADA — regla confirmada por el usuario: un proveedor va en una sola ruta
     * por día; si no, otro acopiador lo vería como "ya entregado" sin haberlo recogido.
     *
     * Con $fecha (lo normal) la regla es POR DÍA — confirmada por el usuario: un proveedor va en
     * una sola ruta por día (en curso o cerrada), y en otra fecha sí puede ir aunque la ruta
     * anterior no se haya cerrado. Lo mismo para el acopiador en buscarAcopiadorIdsConRutaVigente.
     *
     * @param  list<string>  $proveedorIds
     * @return list<OcupacionProveedorRuta>
     */
    public function buscarOcupacionVigente(array $proveedorIds, ?string $excluirRutaId, ?\DateTimeImmutable $fecha = null): array;

    /**
     * Regla confirmada por el usuario: un acopiador solo puede tener UNA ruta EN_CURSO a la
     * vez — al cerrarla (FINALIZADA) queda libre para una ruta nueva, mismo criterio que
     * buscarOcupacionVigente() para proveedores. Acopiadores con una ruta EN_CURSO vigente
     * (excluyendo $excluirRutaId, para poder editar la misma ruta sin toparse consigo misma) y
     * el nombre de esa ruta — sirve tanto para bloquear GuardarRutaAcopio como para que el
     * selector de acopiador solo ofrezca los libres.
     *
     * @return array<string, string> acopiadorId => nombre de la ruta que lo ocupa
     */
    public function buscarAcopiadorIdsConRutaVigente(?string $excluirRutaId, ?\DateTimeImmutable $fecha = null): array;

    /** @return list<RutaAcopio> rutas en curso de días anteriores a $hoy (quedaron sin cerrar). */
    public function listarEnCursoAntesDe(\DateTimeImmutable $hoy): array;
}
