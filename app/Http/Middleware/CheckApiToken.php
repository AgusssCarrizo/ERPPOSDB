<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deja pasar solo a quien manda el token de la API (API_TOKEN en el .env)
 * en el encabezado "Authorization: Bearer <token>". Es para sistemas propios, no para usuarios.
 */
class CheckApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) config('services.api.token');

        // Sin token configurado la API queda cerrada (así no se abre por olvido).
        if ($token === '') {
            return response()->json(['message' => 'La API no está habilitada.'], 503);
        }

        // hash_equals compara en tiempo constante: no da pistas de cuántos caracteres acertaste.
        if (! hash_equals($token, (string) $request->bearerToken())) {
            return response()->json(['message' => 'Token inválido.'], 401);
        }

        return $next($request);
    }
}
