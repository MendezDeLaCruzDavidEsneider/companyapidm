<?php

namespace App\Http\Controllers;

use App\Models\Compania;
use App\Models\Empleado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompaniaController extends Controller
{
    // GET /api/companias
    public function index()
    {
        $companias = Compania::all();
        return response()->json($companias, 200);
    }

    // GET /api/companias/{id}
    public function show($id)
    {
        if (!is_numeric($id) || (int)$id <= 0) {
            return response()->json(['error' => 'El ID debe ser un número entero positivo'], 400);
        }

        $compania = Compania::find($id);
        if (!$compania) {
            return response()->json(['error' => 'compañía no encontrada'], 404);
        }

        return response()->json($compania, 200);
    }

    // POST /api/companias
    public function store(Request $request)
    {
        $data = $request->json()->all();

        $rules = [
            'nombre' => 'required|min:3|max:100',
            'direccion' => 'nullable|string',
            'telefono' => 'required|string|min:7|max:15|regex:/^\d+$/',
        ];

        $this->validateRequest($data, $rules);

        $compania = new Compania();
        $compania->nombre = $data['nombre'];
        $compania->direccion = $data['direccion'] ?? '';
        $compania->telefono = $data['telefono'];
        $compania->save();

        $compania->refresh();

        return response()->json($compania, 201);
    }

    // PUT /api/companias/{id}
    public function update(Request $request, $id)
    {
        if (!is_numeric($id) || (int)$id <= 0) {
            return response()->json(['error' => 'El ID debe ser un número entero positivo'], 400);
        }

        $compania = Compania::find($id);
        if (!$compania) {
            return response()->json(['error' => 'compañía no encontrada'], 404);
        }

        $data = $request->json()->all();

        $rules = [
            'nombre' => 'sometimes|min:3|max:100',
            'direccion' => 'nullable|string',
            'telefono' => 'sometimes|string|min:7|max:15|regex:/^\d+$/',
        ];

        $this->validateRequest($data, $rules);

        if (isset($data['nombre'])) {
            $compania->nombre = $data['nombre'];
        }
        if (array_key_exists('direccion', $data)) {
            $compania->direccion = $data['direccion'] ?? '';
        }
        if (isset($data['telefono'])) {
            $compania->telefono = $data['telefono'];
        }

        $compania->save();

        return response()->json($compania, 200);
    }

    // DELETE /api/companias/{id}
    public function destroy($id)
    {
        if (!is_numeric($id) || (int)$id <= 0) {
            return response()->json(['error' => 'El ID debe ser un número entero positivo'], 400);
        }

        $compania = Compania::find($id);
        if (!$compania) {
            return response()->json(['error' => 'compañía no encontrada'], 404);
        }

        $compania->delete();

        return response()->noContent();
    }

    // GET /api/companias/{id}/empleados
    public function empleados(Request $request, $id)
    {
        if (!is_numeric($id) || (int)$id <= 0) {
            return response()->json(['error' => 'El ID debe ser un número entero positivo'], 400);
        }

        $compania = Compania::find($id);
        if (!$compania) {
            return response()->json(['error' => 'compañía no encontrada'], 404);
        }

        $pagina = $request->query('pagina', '1');
        $tamano = $request->query('tamano', '10');

        if (!ctype_digit(strval($pagina)) || !ctype_digit(strval($tamano)) || (int)$pagina < 1 || (int)$tamano < 1) {
            return response()->json(['error' => 'Parámetros de paginación inválidos'], 400);
        }

        $pagina = (int)$pagina;
        $tamano = (int)$tamano;

        $query = Empleado::where('compania_id', $id);
        $total = $query->count();
        $offset = ($pagina - 1) * $tamano;
        $datos = $query->offset($offset)->limit($tamano)->get();

        $totalPaginas = (int)ceil($total / $tamano);
        if ($totalPaginas === 0) {
            $totalPaginas = 1;
        }

        return response()->json([
            'datos' => $datos,
            'pagina' => $pagina,
            'tamano' => $tamano,
            'total' => $total,
            'totalPaginas' => $totalPaginas,
        ], 200);
    }

    // POST /api/companias/con-empleados
    public function storeConEmpleados(Request $request)
    {
        $data = $request->json()->all();

        // 1. Validar la compañía estructuralmente
        $rules = [
            'nombre' => 'required|min:3|max:100',
            'direccion' => 'required|string',
            'telefono' => 'required|string|min:7|max:15|regex:/^\d+$/',
            'empleados' => 'required|array|min:1',
        ];
        $this->validateRequest($data, $rules);

        // 2. Validar cada empleado estructuralmente
        $empRules = [
            'nombre' => 'required|min:1',
            'apellido' => 'required|min:1',
            'correo' => 'required|email',
            'cargo' => 'required',
            'salario' => 'required|numeric|gt:0',
        ];

        foreach ($data['empleados'] as $i => $empData) {
            $this->validateRequest($empData, $empRules);
        }

        // 3. Lógica Transaccional
        return DB::transaction(function () use ($data) {
            // Crear compañía
            $compania = new Compania();
            $compania->nombre = $data['nombre'];
            $compania->direccion = $data['direccion'];
            $compania->telefono = $data['telefono'];
            $compania->save();

            // Crear empleados
            foreach ($data['empleados'] as $i => $empData) {
                // Verificar que el correo no esté duplicado en empleados en la BD
                if (Empleado::where('correo', $empData['correo'])->exists()) {
                    $this->businessValidationError('correo', 'El correo [' . $empData['correo'] . '] ya está registrado por otro empleado. Transacción cancelada.');
                }

                $empleado = new Empleado();
                $empleado->nombre = $empData['nombre'];
                $empleado->apellido = $empData['apellido'];
                $empleado->correo = $empData['correo'];
                $empleado->cargo = $empData['cargo'];
                $empleado->salario = $empData['salario'];
                $empleado->compania_id = $compania->id;
                $empleado->save();
            }

            $compania->refresh();

            return response()->json([
                'message' => '✅ Compañía y empleados creados en una sola transacción',
                'compania' => $compania,
            ], 201);
        });
    }
}
