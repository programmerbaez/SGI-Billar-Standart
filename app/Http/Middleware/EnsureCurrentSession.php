<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureCurrentSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && (! $user->activo || (int) $request->session()->get('auth.session_version', 0) !== (int) $user->session_version)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'La sesión ha expirado.'], 401)
                : to_route('login')->with('aviso', 'Tu sesión ha expirado. Inicia sesión nuevamente.');
        }

        return $next($request);
    }
}
