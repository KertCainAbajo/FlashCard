<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Sign-in is "Continue with Google" only (see GoogleAuthController and routes/web.php),
     * so none of Fortify's password routes (login form, register, reset, two-factor) are registered.
     */
    public function register(): void
    {
        Fortify::ignoreRoutes();
    }
}
