<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Para lo que no puede funcionar sin correo (recuperar la contraseña). Es un
 * middleware y no una ruta condicional para que alcance con config:cache.
 */
class ExigirCorreo
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('cotiza.correo_activo'), 404);

        return $next($request);
    }
}
