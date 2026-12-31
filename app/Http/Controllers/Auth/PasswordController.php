<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Sesiones;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        // El remember_token nuevo anula el "Recordarme" de los demás.
        $request->user()->forceFill([
            'password' => Hash::make($validated['password']),
            'remember_token' => Str::random(60),
        ])->save();

        // Después del token: si este dispositivo tenía "Recordarme", recibe la cookie nueva.
        Auth::logoutOtherDevices($validated['password']);
        Sesiones::cerrar($request->user(), menos: $request->session()->getId());

        return back()->with('exito', 'Listo. Cerramos tu sesión en los otros dispositivos.');
    }
}
