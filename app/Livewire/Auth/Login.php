<?php

declare(strict_types=1);

namespace App\Livewire\Auth;

use App\Application\Auth\IniciarSesion;
use App\Domain\ResultadoLogin\CredencialesInvalidas;
use App\Domain\ResultadoLogin\CuentaBloqueada;
use App\Domain\ResultadoLogin\Exitoso;
use App\Domain\Usuario as UsuarioDominio;
use App\Infrastructure\Persistence\Eloquent\Usuario as UsuarioEloquent;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Login extends Component
{
    public string $nombreUsuario = '';

    public string $password = '';

    public function iniciarSesion(IniciarSesion $casoDeUso): void
    {
        $this->validate([
            'nombreUsuario' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $resultado = $casoDeUso->ejecutar($this->nombreUsuario, $this->password, now()->toImmutable());

        match (true) {
            $resultado instanceof Exitoso => $this->completarLogin($resultado->usuario),
            $resultado instanceof CuentaBloqueada => $this->addError(
                'nombreUsuario',
                "Esta cuenta está bloqueada por intentos fallidos. Intenta de nuevo en {$resultado->minutosRestantes} minuto(s).",
            ),
            $resultado instanceof CredencialesInvalidas => $this->addError(
                'password',
                'Usuario o contraseña incorrectos.',
            ),
            default => throw new \LogicException('ResultadoLogin no manejado: '.$resultado::class),
        };
    }

    private function completarLogin(UsuarioDominio $usuario): void
    {
        $modelo = UsuarioEloquent::findOrFail($usuario->id);

        Auth::login($modelo);
        session()->regenerate();

        $this->redirect(route('dashboard'), navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.login')->layout('layouts.guest');
    }
}
