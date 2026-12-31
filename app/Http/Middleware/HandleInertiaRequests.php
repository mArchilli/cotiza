<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function handle(Request $request, Closure $next)
    {
        /*
         * Inertia guarda cada pantalla en el historial del navegador y "atrás"
         * la muestra sin consultar al servidor. Cifrado, al cerrar sesión se
         * descarta la clave y ya no se puede leer. El navegador solo puede
         * cifrar con HTTPS o en localhost: entrando por la IP de la PC, no.
         */
        Inertia::encryptHistory($request->isSecure() || in_array($request->getHost(), ['localhost', '127.0.0.1'], true));

        return parent::handle($request, $next);
    }

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user()?->only('id', 'name', 'email', 'email_verified_at', 'rol'),
            ],
            'flash' => [
                'exito' => fn () => $request->session()->get('exito'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
