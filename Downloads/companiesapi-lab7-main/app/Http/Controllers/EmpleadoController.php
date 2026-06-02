<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\Compania;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmpleadoController extends Controller
{
    // GET /api/empleados
    public function index(Request $request)
    {
        $pagina = $request->query('pagina', '1');
        $tamano = $request->query('tamano', '10');
        $orden = $request->query('orden', 'id');
        $dir = $request->query('dir', 'asc');
        $buscar = $request->query('buscar', '');

        if (!ctype_digit(strval($pagina)) || !ctype_digit(strval($tamano)) || (int)$pagina < 1 || (int)$tamano < 1) {
            return response()->json(['error' => 'Parámetros de paginación inválidos'], 400);
        }

        $pagina = (int)$pagina;
        $tamano = (int)$tamano;

        $query = Empleado::query();

        // 1. Filtrado / Búsqueda
        if ($buscar !== '') {
            $buscarLower = '%' . strtolower($buscar) . '%';
            $query->where(function ($q) use ($buscarLower) {
                $q->whereRaw('LOWER(nombre) LIKE ?', [$buscarLower])
                  ->orWhereRaw('LOWER(apellido) LIKE ?', [$buscarLower])
                  ->orWhereRaw('LOWER(correo) LIKE ?', [$buscarLower]);
            });
        }

        $total = $query->count();

        // 2. Ordenamiento Sanitizado
        $allowedColumns = [
            'id' => true,
            'nombre' => true,
            'apellido' => true,
            'correo' => true,
            'cargo' => true,
            'salario' => true,
            'compania_id' => true,
        ];

        $ordenCol = 'id';
        if (isset($allowedColumns[strtolower($orden)])) {
            $ordenCol = strtolower($orden);
        }

        $ordenDir = 'asc';
        if (strtolower($dir) === 'desc') {
            $ordenDir = 'desc';
        }

        // 3. Paginación y Datos
        $offset = ($pagina - 1) * $tamano;
        $datos = $query->orderBy($ordenCol, $ordenDir)
                       ->offset($offset)
                       ->limit($tamano)
                       ->get();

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

    // GET /api/empleados/{id}
    public function show($id)
    {
        if (!is_numeric($id) || (int)$id <= 0) {
            return response()->json(['error' => 'El ID debe ser un número entero positivo'], 400);
        }

        $empleado = Empleado::find($id);
        if (!$empleado) {
            return response()->json(['error' => 'empleado no encontrado'], 404);
        }

        return response()->json($empleado, 200);
    }

    // POST /api/empleados
    public function store(Request $request)
    {
        $data = $request->json()->all();

        $rules = [
            'nombre' => 'required|min:1',
            'apellido' => 'required|min:1',
            'correo' => 'required|email',
            'cargo' => 'required',
            'salario' => 'required|numeric|gt:0',
            'compania_id' => 'required|integer',
        ];

        $this->validateRequest($data, $rules);

        // Validar que la compañía existe
        if (!Compania::where('id', $data['compania_id'])->exists()) {
            $this->businessValidationError('compania_id', 'La compañía especificada no existe');
        }

        // Validar correo electrónico único en empleados
        if (Empleado::where('correo', $data['correo'])->exists()) {
            $this->businessValidationError('correo', 'El correo electrónico ya se encuentra registrado por otro empleado');
        }

        $empleado = new Empleado();
        $empleado->nombre = $data['nombre'];
        $empleado->apellido = $data['apellido'];
        $empleado->correo = $data['correo'];
        $empleado->cargo = $data['cargo'];
        $empleado->salario = $data['salario'];
        $empleado->compania_id = $data['compania_id'];
        $empleado->save();

        return response()->json($empleado, 201);
    }

    // PUT /api/empleados/{id}
    public function update(Request $request, $id)
    {
        return $this->updateOrCreatePartial($request, $id, false);
    }

    // PATCH /api/empleados/{id}
    public function patch(Request $request, $id)
    {
        return $this->updateOrCreatePartial($request, $id, true);
    }

    // DELETE /api/empleados/{id}
    public function destroy($id)
    {
        if (!is_numeric($id) || (int)$id <= 0) {
            return response()->json(['error' => 'El ID debe ser un número entero positivo'], 400);
        }

        $empleado = Empleado::find($id);
        if (!$empleado) {
            return response()->json(['error' => 'empleado no encontrado'], 404);
        }

        $empleado->delete();

        return response()->noContent();
    }

    // POST /api/empleados/lote
    public function storeLote(Request $request)
    {
        $list = $request->json()->all();

        if (!is_array($list) || empty($list)) {
            $this->validateRequest([], ['empleados' => 'required|min:1']);
        }

        $rules = [
            'nombre' => 'required|min:1',
            'apellido' => 'required|min:1',
            'correo' => 'required|email',
            'cargo' => 'required',
            'salario' => 'required|numeric|gt:0',
            'compania_id' => 'required|integer',
        ];

        // Validar cada elemento estructuralmente
        foreach ($list as $i => $empData) {
            $this->validateRequest($empData, $rules);
        }

        return DB::transaction(function () use ($list) {
            $empleadosCreados = [];

            foreach ($list as $i => $empData) {
                // Validar que la compañía existe
                if (!Compania::where('id', $empData['compania_id'])->exists()) {
                    // Go string(rune(i)) logic corresponds to ASCII character
                    $this->businessValidationError('compania_id', 'La compañía especificada en el índice ' . chr($i) . ' no existe');
                }

                // Validar correo único
                if (Empleado::where('correo', $empData['correo'])->exists()) {
                    $this->businessValidationError('correo', 'El correo [' . $empData['correo'] . '] ya está registrado por otro empleado. Transacción cancelada.');
                }

                $empleado = new Empleado();
                $empleado->nombre = $empData['nombre'];
                $empleado->apellido = $empData['apellido'];
                $empleado->correo = $empData['correo'];
                $empleado->cargo = $empData['cargo'];
                $empleado->salario = $empData['salario'];
                $empleado->compania_id = $empData['compania_id'];
                $empleado->save();

                $empleadosCreados[] = $empleado;
            }

            return response()->json([
                'message' => '✅ Empleados creados exitosamente en lote',
                'empleados' => $empleadosCreados,
            ], 201);
        });
    }

    // DELETE /api/empleados/lote
    public function destroyLote(Request $request)
    {
        $data = $request->json()->all();

        if (!is_array($data) || !isset($data['ids']) || !is_array($data['ids']) || empty($data['ids'])) {
            $this->validateRequest([], ['ids' => 'required|min:1']);
        }

        $ids = $data['ids'];

        return DB::transaction(function () use ($ids) {
            foreach ($ids as $id) {
                $empleado = Empleado::find($id);
                if (!$empleado) {
                    // Return 500 with exact Go message
                    return response()->json(['error' => 'empleado con ID ' . chr($id) . ' no existe'], 500);
                }
                $empleado->delete();
            }

            return response()->noContent();
        });
    }

    private function updateOrCreatePartial(Request $request, $id, bool $isPatch)
    {
        if (!is_numeric($id) || (int)$id <= 0) {
            return response()->json(['error' => 'El ID debe ser un número entero positivo'], 400);
        }

        $empleado = Empleado::find($id);
        if (!$empleado) {
            return response()->json(['error' => 'empleado no encontrado'], 404);
        }

        $data = $request->json()->all();

        $rules = [
            'nombre' => ($isPatch ? 'sometimes' : 'required') . '|min:1',
            'apellido' => ($isPatch ? 'sometimes' : 'required') . '|min:1',
            'correo' => ($isPatch ? 'sometimes' : 'required') . '|email',
            'cargo' => ($isPatch ? 'sometimes' : 'required'),
            'salario' => ($isPatch ? 'sometimes' : 'required') . '|numeric|gt:0',
            'compania_id' => ($isPatch ? 'sometimes' : 'required') . '|integer',
        ];

        $this->validateRequest($data, $rules);

        if (isset($data['compania_id'])) {
            if (!Compania::where('id', $data['compania_id'])->exists()) {
                $this->businessValidationError('compania_id', 'La compañía especificada no existe');
            }
            $empleado->compania_id = $data['compania_id'];
        }

        if (isset($data['correo'])) {
            if (Empleado::where('correo', $data['correo'])->where('id', '!=', $id)->exists()) {
                $this->businessValidationError('correo', 'El correo electrónico ya se encuentra registrado por otro empleado');
            }
            $empleado->correo = $data['correo'];
        }

        if (isset($data['nombre'])) {
            $empleado->nombre = $data['nombre'];
        }
        if (isset($data['apellido'])) {
            $empleado->apellido = $data['apellido'];
        }
        if (isset($data['cargo'])) {
            $empleado->cargo = $data['cargo'];
        }
        if (isset($data['salario'])) {
            $empleado->salario = $data['salario'];
        }

        $empleado->save();

        return response()->json($empleado, 200);
    }
}
