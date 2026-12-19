<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecoveryNoCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = config('session.driver') === 'cookie'
            ? response('La recuperación de contraseña no está disponible temporalmente.', 503)
            : $next($request);
        $response->headers->set('Cache-Control', 'no-store, private, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
