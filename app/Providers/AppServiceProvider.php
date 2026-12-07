<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;


use Illuminate\Pagination\Paginator;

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
        Paginator::defaultView('vendor.pagination.anturios');
        Paginator::defaultSimpleView('vendor.pagination.anturios-simple');

        // El Administrador tiene acceso total a todas las funcionalidades del sistema
        Gate::before(function ($user, $ability) {
            if ($user->esAdministrador()) {
                return true;
            }
        });
    }
}
