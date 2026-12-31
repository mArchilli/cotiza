<?php

namespace App\Http\Controllers;

use App\Models\Preciario;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return Inertia::render('Dashboard', [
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
