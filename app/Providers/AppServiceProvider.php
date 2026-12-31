<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;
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
        Vite::prefetch(concurrency: 3);

        if ($this->app->isProduction()) {
            URL::forceScheme('https');

            /*
             * Con MAIL_MAILER=log el correo entero iría al log, con el enlace que
             * permite elegir la contraseña de una cuenta: no se registra.
             */
            config(['mail.mailers.log.channel' => 'null']);
        }

        // Búsqueda con autocompletado: holgado para tipear, corto para abusar.
        RateLimiter::for('catalogo', fn (Request $request) => Limit::perMinute(90)->by($request->user()->id));
    }
}
