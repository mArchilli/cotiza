<?php

namespace App\Http\Controllers;

use App\Enums\Rol;
use App\Models\Preciario;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $contratistas = fn (bool $activo) => User::where('rol', Rol::Contratista)->where('activo', $activo)->count();

        return Inertia::render('Dashboard', [
            'contratistas' => $request->user()->esSuperadmin()
                ? ['activos' => $contratistas(true), 'desactivados' => $contratistas(false)]
                : null,
            // Solo viaja para el superadmin.
            'preciarios' => $request->user()->esSuperadmin()
                ? Preciario::orderBy('orden')->with('versionVigente')->get()->map(fn (Preciario $preciario) => [
                    'nombre' => $preciario->nombre,
                    'mesBase' => $preciario->versionVigente?->mes_base->toDateString(),
                ])
                : null,
        ]);
    }
}
