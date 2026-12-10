<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AccesoController extends Controller
{
    public function entrar(Request $request): RedirectResponse
    {
        $datos = $request->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:255']);
        if (! Auth::attempt($datos + ['activo' => true])) {
            throw ValidationException::withMessages(['email' => 'El correo o la contraseña son incorrectos.']);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('tablero'));
    }

    public function salir(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('portada');
    }
}
