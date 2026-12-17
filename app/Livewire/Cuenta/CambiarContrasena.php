<?php

declare(strict_types=1);

namespace App\Livewire\Cuenta;

use App\Application\Auth\CambiarContrasena as CambiarContrasenaCasoDeUso;
use App\Domain\Exceptions\CambioContrasenaInvalidoException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Cualquier usuario cambia su propia contraseña desde el panel web. Al cambiarla se cierran sus
 * otras sesiones web y las de la app (tokens): con la contraseña vieja ya no se entra a ningún lado.
 */
class CambiarContrasena extends Component
{
    public string $actual = '';

    public string $nueva = '';

    public string $confirmacion = '';

    public bool $cambiada = false;

    public function guardar(CambiarContrasenaCasoDeUso $cambiar): void
    {
        $this->cambiada = false;
        $this->validate([
            'actual' => ['required', 'string'],
            'nueva' => ['required', 'string', 'max:100'],
            'confirmacion' => ['required', 'same:nueva'],
        ], [
            'confirmacion.same' => 'La confirmación no coincide con la nueva contraseña.',
        ], [
            'actual' => 'contraseña actual',
            'nueva' => 'nueva contraseña',
            'confirmacion' => 'confirmación',
        ]);

        $clave = 'cambiar-contrasena:'.auth()->id();
        if (RateLimiter::tooManyAttempts($clave, 5)) {
            $this->addError('actual', 'Demasiados intentos. Espera un minuto y vuelve a probar.');

            return;
        }
        RateLimiter::hit($clave, 60);

        $usuario = auth()->user();

        try {
            $cambiar->ejecutar($usuario->id, $this->actual, $this->nueva);
        } catch (CambioContrasenaInvalidoException $e) {
            $this->addError($e->campo, $e->getMessage());

            return;
        }

        RateLimiter::clear($clave);
        $usuario->tokens()->delete();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $usuario->id)
                ->where('id', '!=', session()->getId())
                ->delete();
        }
        session()->regenerate();

        $this->reset(['actual', 'nueva', 'confirmacion']);
        $this->cambiada = true;
    }

    public function render()
    {
        return view('livewire.cuenta.cambiar-contrasena')
            ->layout('layouts.app', ['title' => 'Cambiar contraseña']);
    }
}
