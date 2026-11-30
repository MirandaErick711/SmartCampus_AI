<?php

namespace App\Providers;

use App\Services\ClasificadorIA;
use App\Services\MotorIA;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Segundo "broker" de contraseñas con vencimiento más largo, solo para invitaciones
        // (nuevo usuario o nuevo administrador). Usa la misma tabla password_reset_tokens.
        config([
            'auth.passwords.invitaciones' => [
                'provider' => 'users',
                'table'    => 'password_reset_tokens',
                'expire'   => (int) config('smartcampus.invitacion_min', 4320),
                'throttle' => 60,
            ],
        ]);

        // Qué método clasifica las incidencias (por ahora, el motor de reglas).
        $this->app->bind(ClasificadorIA::class, MotorIA::class);
    }

    public function boot(): void
    {
        //
    }
}
