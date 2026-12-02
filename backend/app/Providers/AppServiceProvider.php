<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\UsuarioPolicy;
use Illuminate\Support\Facades\Gate;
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

        // Los limites de solicitudes estan en RateLimitServiceProvider (spec 004).
    }
}
