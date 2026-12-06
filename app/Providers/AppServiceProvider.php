<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
        // Gunakan tampilan pagination Bootstrap 5 agar serasi dengan tema Kura Kura Laundry
        Paginator::useBootstrapFive();

        // Force HTTPS di production (Railway) agar asset/link tidak kena Mixed Content
        if ($this->app->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
