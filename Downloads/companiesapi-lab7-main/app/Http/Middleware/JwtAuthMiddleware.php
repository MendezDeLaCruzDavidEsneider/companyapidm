<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JwtAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = $request->header('Authorization');
        if (!$authHeader) {
            return response()->json(['error' => 'cabecera Authorization ausente'], 401);
        }

        $parts = explode(' ', $authHeader);
        if (count($parts) !== 2 || $parts[0] !== 'Bearer') {
            return response()->json(['error' => 'formato de token inválido, debe ser Bearer <token>'], 401);
        }

        $tokenString = $parts[1];
        $secret = env('JWT_SECRET', 'super_secreto_desarrollo_12345');
        if (strlen($secret) < 32) {
            $secret = str_pad($secret, 32, '0');
        }

        try {
            $decoded = JWT::decode($tokenString, new Key($secret, 'HS256'));
            
            // Set attributes on the request
            $request->attributes->set('user_id', $decoded->user_id);
            $request->attributes->set('user_correo', $decoded->correo);
            $request->attributes->set('user_rol', $decoded->rol);
            $request->attributes->set('user_compania_id', $decoded->compania_id ?? null);
            
            return $next($request);
        } catch (Exception $e) {
            return response()->json(['error' => 'token ausente, inválido o expirado'], 401);
        }
    }
}
