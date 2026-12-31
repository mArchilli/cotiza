<?php

use App\Http\Middleware\CerrarSesionSiInactivo;
use App\Http\Middleware\EnvioUnico;
use App\Http\Middleware\ExigirCorreo;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\NoGuardarEnCache;
use App\Http\Middleware\SoloModo;
use App\Http\Middleware\VerificarRol;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        /*
         * El hosting puede recibir HTTPS en un proxy delante de PHP. Solo se le
         * cree el protocolo: la IP la sigue dando la conexión (el límite de
         * intentos de ingreso depende de ella).
         */
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);

        // Antes que todos: cubre también lo que cortan el login, el CSRF o los límites.
        $middleware->web(prepend: [
            NoGuardarEnCache::class,
        ]);

        // Una sesión abierta con la contraseña anterior deja de servir.
        $middleware->authenticateSessions();

        $middleware->web(append: [
            CerrarSesionSiInactivo::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'rol' => VerificarRol::class,
            'correo' => ExigirCorreo::class,
            'envio-unico' => EnvioUnico::class,
            'solo-modo' => SoloModo::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Cambiar un presupuesto aprobado: se vuelve a la pantalla con el aviso.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() === 423 && ! $request->expectsJson()) {
                return back(303)->with('error', $e->getMessage());
            }
        });
    })->create();
