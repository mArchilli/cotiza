<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarRol
{
    /**
     * Uso: ->middleware('rol:superadmin'). Admite varios roles separados por coma.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless(
            in_array($request->user()?->rol->value, $roles, true),
            403,
            'No tenés permiso para acceder a esta sección.',
        );

        return $next($request);
    }
}
