<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * El celular puede ser compartido: el navegador no guarda ninguna respuesta de
 * la app, para que después de cerrar sesión no se pueda volver con "atrás" a
 * ver presupuestos. Vale también para las pantallas de invitado.
 *
 * Los archivos estáticos (build, íconos) no pasan por acá: los sirve Apache.
 */
class NoGuardarEnCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);

        $respuesta->headers->set('Cache-Control', 'no-store, private');
        $respuesta->headers->set('Pragma', 'no-cache');

        return $respuesta;
    }
}
