<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Corta la sesión de un usuario desactivado después de haber ingresado
 * (incluye el ingreso automático por la cookie "Recordarme").
 */
class CerrarSesionSiInactivo
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->activo) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();
            Inertia::clearHistory();

            return redirect()->route('login')->withErrors(['email' => trans('auth.inactive')]);
        }

        return $next($request);
    }
}
