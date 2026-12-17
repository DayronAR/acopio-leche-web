<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // La app móvil (Ktor client) espera el objeto/array plano, no envuelto en "data".
        JsonResource::withoutWrapping();

        // Límite por IP para POST /api/v1/auth/login (docs/api-contrato.md), independiente del
        // bloqueo por cuenta (3 intentos/10 min por usuario, ver PoliticaBloqueoLogin).
        RateLimiter::for('auth-login', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });
    }
}
