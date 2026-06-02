<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Empleado;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EsPropietarioDeCompaniaMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $userRol = $request->attributes->get('user_rol');
        if (!$userRol) {
            return response()->json(['error' => 'usuario no autenticado'], 401);
        }

        if ($userRol === 'ADMIN') {
            return $next($request);
        }

        $userCompanyId = $request->attributes->get('user_compania_id');
        if (is_null($userCompanyId)) {
            return response()->json(['error' => 'acceso denegado: el usuario no pertenece a ninguna compañía'], 403);
        }

        $empId = $request->route('id');
        if (!$empId) {
            return response()->json(['error' => 'ID del empleado ausente'], 400);
        }

        $empleado = Empleado::find($empId);
        if (!$empleado) {
            return response()->json(['error' => 'empleado no encontrado'], 404);
        }

        if ((int)$empleado->compania_id !== (int)$userCompanyId) {
            return response()->json(['error' => 'acceso denegado: no es propietario de esta compañía'], 403);
        }

        return $next($request);
    }
}
