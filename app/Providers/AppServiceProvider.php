<?php

namespace App\Providers;

use App\Services\ClasificadorGemini;
use App\Services\ClasificadorIA;
use App\Services\ClasificadorRegistrado;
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

        // Qué método clasifica las incidencias. Gemini solo si está activado en .env y hay clave;
        // en cualquier otro caso, el motor de reglas. Toda llamada queda registrada en ia_interacciones.
        $this->app->bind(ClasificadorIA::class, function ($app) {
            $usaGemini = config('smartcampus.ia.proveedor') === 'gemini' && filled(config('smartcampus.ia.key'));

            return new ClasificadorRegistrado($usaGemini ? $app->make(ClasificadorGemini::class) : $app->make(MotorIA::class));
        });
    }

    public function boot(): void
    {
        //
    }
}
