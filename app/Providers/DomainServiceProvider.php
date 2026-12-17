<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Repositories\AcopiadorRepositorio;
use App\Domain\Repositories\AnalisisCalidadRepositorio;
use App\Domain\Repositories\CentroAcopioRepositorio;
use App\Domain\Repositories\CompraRepositorio;
use App\Domain\Repositories\EntregaRepositorio;
use App\Domain\Repositories\EventoEstadoInsumoRepositorio;
use App\Domain\Repositories\InsumoLacteoRepositorio;
use App\Domain\Repositories\LiquidacionRepositorio;
use App\Domain\Repositories\MovimientoInsumoRepositorio;
use App\Domain\Repositories\MovimientoProductoVentaRepositorio;
use App\Domain\Repositories\PagoRepositorio;
use App\Domain\Repositories\PrecioTemporadaRepositorio;
use App\Domain\Repositories\MovimientosKardexRepositorio;
use App\Domain\Repositories\ProduccionDerivadoRepositorio;
use App\Domain\Repositories\ProductoVentaRepositorio;
use App\Domain\Repositories\ProveedorRepositorio;
use App\Domain\Repositories\RangoCalidadRepositorio;
use App\Domain\Repositories\RecetaRepositorio;
use App\Domain\Repositories\ReunionRepositorio;
use App\Domain\Repositories\RutaAcopioRepositorio;
use App\Domain\Repositories\SancionAplicadaRepositorio;
use App\Domain\Repositories\SerieComprobanteRepositorio;
use App\Domain\Repositories\UbicacionProveedorRepositorio;
use App\Domain\Repositories\UsuarioRepositorio;
use App\Domain\Repositories\VentaRepositorio;
use App\Domain\Services\HasherDeContrasena;
use App\Infrastructure\Persistence\Repositories\AcopiadorRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\AnalisisCalidadRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\CentroAcopioRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\CompraRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\EntregaRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\EventoEstadoInsumoRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\InsumoLacteoRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\LiquidacionRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\MovimientoInsumoRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\MovimientoProductoVentaRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\PagoRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\PrecioTemporadaRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\MovimientosKardexRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\ProduccionDerivadoRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\ProductoVentaRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\ProveedorRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\RangoCalidadRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\RecetaRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\ReunionRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\RutaAcopioRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\SancionAplicadaRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\SerieComprobanteRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\UbicacionProveedorRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\UsuarioRepositorioEloquent;
use App\Infrastructure\Persistence\Repositories\VentaRepositorioEloquent;
use App\Infrastructure\Security\HasherDeContrasenaLaravel;
use Illuminate\Support\ServiceProvider;

/**
 * Ata los puertos del dominio (interfaces) a sus implementaciones de Infraestructura. Los
 * casos de uso (app/Application) dependen solo de los puertos, nunca de estas clases concretas.
 */
class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UsuarioRepositorio::class, UsuarioRepositorioEloquent::class);
        $this->app->bind(HasherDeContrasena::class, HasherDeContrasenaLaravel::class);
        $this->app->bind(RangoCalidadRepositorio::class, RangoCalidadRepositorioEloquent::class);
        $this->app->bind(ProveedorRepositorio::class, ProveedorRepositorioEloquent::class);
        $this->app->bind(AcopiadorRepositorio::class, AcopiadorRepositorioEloquent::class);
        $this->app->bind(CentroAcopioRepositorio::class, CentroAcopioRepositorioEloquent::class);
        $this->app->bind(ReunionRepositorio::class, ReunionRepositorioEloquent::class);
        $this->app->bind(RutaAcopioRepositorio::class, RutaAcopioRepositorioEloquent::class);
        $this->app->bind(PrecioTemporadaRepositorio::class, PrecioTemporadaRepositorioEloquent::class);
        $this->app->bind(EntregaRepositorio::class, EntregaRepositorioEloquent::class);
        $this->app->bind(AnalisisCalidadRepositorio::class, AnalisisCalidadRepositorioEloquent::class);
        $this->app->bind(SancionAplicadaRepositorio::class, SancionAplicadaRepositorioEloquent::class);
        $this->app->bind(LiquidacionRepositorio::class, LiquidacionRepositorioEloquent::class);
        $this->app->bind(PagoRepositorio::class, PagoRepositorioEloquent::class);
        $this->app->bind(ProduccionDerivadoRepositorio::class, ProduccionDerivadoRepositorioEloquent::class);
        $this->app->bind(MovimientosKardexRepositorio::class, MovimientosKardexRepositorioEloquent::class);
        $this->app->bind(InsumoLacteoRepositorio::class, InsumoLacteoRepositorioEloquent::class);
        $this->app->bind(RecetaRepositorio::class, RecetaRepositorioEloquent::class);
        $this->app->bind(MovimientoInsumoRepositorio::class, MovimientoInsumoRepositorioEloquent::class);
        $this->app->bind(EventoEstadoInsumoRepositorio::class, EventoEstadoInsumoRepositorioEloquent::class);
        $this->app->bind(ProductoVentaRepositorio::class, ProductoVentaRepositorioEloquent::class);
        $this->app->bind(MovimientoProductoVentaRepositorio::class, MovimientoProductoVentaRepositorioEloquent::class);
        $this->app->bind(VentaRepositorio::class, VentaRepositorioEloquent::class);
        $this->app->bind(SerieComprobanteRepositorio::class, SerieComprobanteRepositorioEloquent::class);
        $this->app->bind(CompraRepositorio::class, CompraRepositorioEloquent::class);
        $this->app->bind(UbicacionProveedorRepositorio::class, UbicacionProveedorRepositorioEloquent::class);
    }
}
