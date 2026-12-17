<?php

use App\Application\Rutas\CerrarRutasVencidas;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Respaldo del cierre automático de rutas de días pasados (también corre al abrir Rutas y al
// bajar datos a la app), por si el hosting tiene el cron de `schedule:run` configurado.
Schedule::call(fn () => app(CerrarRutasVencidas::class)->ejecutar(new DateTimeImmutable('today')))
    ->dailyAt('00:05')
    ->name('cerrar-rutas-vencidas');
