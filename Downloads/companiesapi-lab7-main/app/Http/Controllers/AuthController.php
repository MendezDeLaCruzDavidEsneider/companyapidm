<?php

namespace App\Http\Controllers;

use App\Models\Usuario;
use App\Models\Compania;
use Illuminate\Http\Request;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    // POST /api/auth/registro
    public function registro(Request $request)
    {
        $data = $request->json()->all();

        $rules = [
            'nombre' => 'required|min:3|max:100',
            'correo' => 'required|email',
            'contrasena' => 'required|min:6',
            'rol' => 'required|in:ADMIN,USUARIO',
            'compania_id' => 'nullable|integer',
        ];

        $this->validateRequest($data, $rules);

        // Validar correo único en usuarios
        $correo = $data['correo'];
        if (Usuario::where('correo', $correo)->exists()) {
            $this->businessValidationError('correo', 'El correo ya está registrado por otro usuario');
        }

        // Si el rol es USUARIO y tiene compania_id, validar que la compañía exista
        $rol = $data['rol'];
        $companiaId = $data['compania_id'] ?? null;
        if ($rol === 'USUARIO' && !is_null($companiaId)) {
            if (!Compania::where('id', $companiaId)->exists()) {
                $this->businessValidationError('compania_id', 'La compañía especificada no existe');
            }
        }

        // Crear usuario
        $usuario = new Usuario();
        $usuario->nombre = $data['nombre'];
        $usuario->correo = $correo;
        $usuario->contrasena_hash = Hash::make($data['contrasena']);
        $usuario->rol = $rol;
        $usuario->compania_id = $companiaId;
        $usuario->save();

        // Refresh model to get database defaults like fecha_creacion
        $usuario->refresh();

        return response()->json([
            'message' => '✅ Usuario registrado exitosamente',
            'usuario' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'correo' => $usuario->correo,
                'rol' => $usuario->rol,
                'compania_id' => $usuario->compania_id,
                'fecha_creacion' => $usuario->fecha_creacion,
            ]
        ], 201);
    }

    // POST /api/auth/login
    public function login(Request $request)
    {
        $data = $request->json()->all();

        $rules = [
            'correo' => 'required|email',
            'contrasena' => 'required',
        ];

        $this->validateRequest($data, $rules);

        $usuario = Usuario::where('correo', $data['correo'])->first();
        if (!$usuario) {
            return $this->loginInvalidCredentials('correo');
        }

        if (!Hash::check($data['contrasena'], $usuario->contrasena_hash)) {
            return $this->loginInvalidCredentials('contrasena');
        }

        // Generar JWT
        $secret = env('JWT_SECRET', 'super_secreto_desarrollo_12345');
        if (strlen($secret) < 32) {
            $secret = str_pad($secret, 32, '0');
        }
        $payload = [
            'user_id' => $usuario->id,
            'correo' => $usuario->correo,
            'rol' => $usuario->rol,
            'compania_id' => $usuario->compania_id,
            'iss' => 'companies-api',
            'iat' => time(),
            'exp' => time() + (24 * 3600), // 24 horas
        ];

        $token = JWT::encode($payload, $secret, 'HS256');

        return response()->json([
            'token' => $token,
            'usuario' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'correo' => $usuario->correo,
                'rol' => $usuario->rol,
            ]
        ], 200);
    }

    // GET /api/auth/perfil
    public function perfil(Request $request)
    {
        $userId = $request->attributes->get('user_id');
        if (!$userId) {
            return response()->json(['error' => 'Usuario no autenticado'], 401);
        }

        $usuario = Usuario::find($userId);
        if (!$usuario) {
            return response()->json(['error' => 'usuario no encontrado'], 404);
        }

        return response()->json([
            'id' => $usuario->id,
            'nombre' => $usuario->nombre,
            'correo' => $usuario->correo,
            'rol' => $usuario->rol,
            'compania_id' => $usuario->compania_id,
            'fecha_creacion' => $usuario->fecha_creacion,
        ], 200);
    }

    private function loginInvalidCredentials($field)
    {
        $validator = Validator::make([], []);
        throw new ValidationException($validator, response()->json([
            'mensaje' => 'Credenciales inválidas',
            'errores' => [
                [
                    'campo' => $field,
                    'detalle' => 'El correo o la contraseña son incorrectos'
                ]
            ]
        ], 422));
    }
}
