<?php

namespace App\Http\Controllers;

use App\Exportacion\Paleta;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
            'emisor' => $request->user()->only('empresa', 'color_pdf'),
            'coloresPdf' => $request->user()->esSuperadmin() ? Paleta::paraElegir() : null,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('exito', 'Guardamos tus datos.');
    }

    /**
     * Nadie puede eliminar su propia cuenta: las bajas las hace el superadmin.
     */
    public function destroy(): never
    {
        abort(403, 'No podés eliminar tu cuenta. Las bajas las hace el administrador.');
    }
}
