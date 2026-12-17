<?php

declare(strict_types=1);

namespace App\Support;

use App\Domain\Enums\RolUsuario;
use App\Infrastructure\Persistence\Eloquent\Usuario;

/**
 * Navegación del panel web: grupos (pestañas de arriba) con sus secciones (sub-pestañas), según
 * el rol — los mismos permisos que las rutas de routes/web.php. Una sola fuente para el menú de
 * pestañas, la barra de íconos y el grupo activo, en vez de repetir los @if en el layout.
 */
final class MenuPanel
{
    private const A = RolUsuario::ADMINISTRADOR;

    private const P = RolUsuario::ENCARGADO_PAGOS;

    private const L = RolUsuario::PRODUCTOR_LACTEOS;

    /**
     * @return list<array{clave: string, titulo: string, icono: string, secciones: list<array{titulo: string, ruta: string, patron: string, icono: string}>}>
     */
    public static function grupos(?Usuario $usuario): array
    {
        $rol = $usuario?->rol;
        $todos = [self::A, self::P, self::L];

        $grupos = [
            ['clave' => 'panel', 'titulo' => 'Panel', 'icono' => 'panel', 'secciones' => [
                ['Panel de control', 'dashboard', 'dashboard', 'panel', $todos],
            ]],
            ['clave' => 'operacion', 'titulo' => 'Operación', 'icono' => 'gota', 'secciones' => [
                ['Entregas', 'entregas.index', 'entregas.*', 'gota', $todos],
                ['Calidad', 'calidad.index', 'calidad.*', 'escudo', $todos],
                ['Rutas', 'rutas.index', 'rutas.*', 'camion', [self::A]],
                ['Reclamos', 'reclamos.index', 'reclamos.*', 'mensaje', [self::A]],
            ]],
            ['clave' => 'padron', 'titulo' => 'Padrón', 'icono' => 'personas', 'secciones' => [
                ['Proveedores', 'proveedores.index', 'proveedores.*', 'personas', [self::A]],
                ['Acopiadores', 'acopiadores.index', 'acopiadores.*', 'persona', [self::A]],
                ['Centros de acopio', 'centros-acopio.index', 'centros-acopio.*', 'casa', [self::A]],
                ['Reuniones', 'reuniones.index', 'reuniones.*', 'calendario', [self::A]],
                ['Rangos de calidad', 'rangos-calidad.index', 'rangos-calidad.*', 'ajustes', [self::A]],
                ['Productos de venta', 'productos-venta.index', 'productos-venta.*', 'etiqueta', [self::A]],
            ]],
            ['clave' => 'dinero', 'titulo' => 'Dinero', 'icono' => 'billete', 'secciones' => [
                ['Precios de temporada', 'precios-temporada.index', 'precios-temporada.*', 'grafico', [self::A]],
                ['Liquidaciones', 'liquidaciones.index', 'liquidaciones.*', 'billete', [self::A, self::P]],
                ['Pagos', 'pagos.index', 'pagos.*', 'tarjeta', [self::A, self::P]],
            ]],
            ['clave' => 'produccion', 'titulo' => 'Producción', 'icono' => 'caja', 'secciones' => [
                ['Producción', 'produccion-derivados.index', 'produccion-derivados.*', 'matraz', [self::A, self::L]],
                ['Recetas', 'recetas.index', 'recetas.*', 'libro', [self::A, self::L]],
                ['Insumos', 'insumos.index', 'insumos.*', 'paquete', [self::A, self::L]],
                ['Compras', 'compras.index', 'compras.*', 'carrito', [self::A, self::L]],
                ['Inventario', 'inventario.index', 'inventario.*', 'caja', [self::A, self::L]],
                ['Ventas', 'ventas.index', 'ventas.*', 'bolsa', [self::A, self::L]],
            ]],
            ['clave' => 'admin', 'titulo' => 'Administración', 'icono' => 'ajustes', 'secciones' => [
                ['Usuarios', 'usuarios.index', 'usuarios.*', 'persona', [self::A]],
                ['Auditoría', 'auditoria.index', 'auditoria.*', 'lista', [self::A]],
                ['Reportes', 'reportes.index', 'reportes.*', 'grafico', [self::A]],
            ]],
        ];

        $visibles = [];
        foreach ($grupos as $grupo) {
            $secciones = [];
            foreach ($grupo['secciones'] as [$titulo, $ruta, $patron, $icono, $roles]) {
                if (in_array($rol, $roles, true)) {
                    $secciones[] = ['titulo' => $titulo, 'ruta' => $ruta, 'patron' => $patron, 'icono' => $icono];
                }
            }
            if ($secciones !== []) {
                $visibles[] = [...$grupo, 'secciones' => $secciones];
            }
        }

        return $visibles;
    }

    /** Grupo de la pantalla actual (o el primero si la ruta no está en el menú, p. ej. cambiar contraseña). */
    public static function grupoActivo(array $grupos): ?array
    {
        foreach ($grupos as $grupo) {
            foreach ($grupo['secciones'] as $seccion) {
                if (request()->routeIs($seccion['patron'])) {
                    return $grupo;
                }
            }
        }

        return null;
    }

    /** Accesos rápidos de la barra de íconos: las secciones de uso diario que el rol puede ver. */
    public static function accesosRapidos(array $grupos): array
    {
        $preferidas = ['dashboard', 'entregas.index', 'rutas.index', 'liquidaciones.index', 'ventas.index', 'inventario.index', 'reclamos.index'];
        $todas = array_merge(...array_map(fn ($g) => $g['secciones'], $grupos));

        return array_values(array_filter($todas, fn ($s) => in_array($s['ruta'], $preferidas, true)));
    }
}
