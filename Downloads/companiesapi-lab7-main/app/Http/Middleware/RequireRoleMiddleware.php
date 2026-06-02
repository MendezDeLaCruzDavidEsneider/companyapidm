<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireRoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $userRol = $request->attributes->get('user_rol');
        if (!$userRol) {
            return response()->json(['error' => 'usuario no autenticado'], 401);
        }

        if (!in_array($userRol, $roles)) {
            return response()->json(['error' => 'acceso denegado: rol insuficiente'], 403);
        }

        return $next($request);
    }
}
