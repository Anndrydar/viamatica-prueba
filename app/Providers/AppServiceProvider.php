<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UsuarioPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(User::class, UsuarioPolicy::class);

        // Limita fuerza bruta por IP + identificador de login.
        RateLimiter::for('login', function (Request $request) {
            $clave = mb_strtolower((string) $request->input('login')) . '|' . $request->ip();

            return [
                Limit::perMinute(10)->by($clave),
                Limit::perMinute(30)->by($request->ip()),
            ];
        });

        // Evita abuso del envio de correos de recuperacion.
        RateLimiter::for('recuperacion', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });
    }
}
