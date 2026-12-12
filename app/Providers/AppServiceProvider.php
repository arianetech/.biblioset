<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Derrière un tunnel ou un reverse proxy HTTPS : toutes les adresses générées restent en HTTPS.
        // Un en-tête falsifié ne peut que forcer le HTTPS, jamais l'affaiblir.
        if (str_starts_with((string) config('app.url'), 'https://') || request()->header('X-Forwarded-Proto') === 'https') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
        Paginator::useBootstrapFive();
    }
}
