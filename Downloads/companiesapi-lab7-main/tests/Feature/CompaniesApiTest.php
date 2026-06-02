<?php

namespace Tests\Feature;

use App\Models\Compania;
use App\Models\Empleado;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompaniesApiTest extends TestCase
{
    use RefreshDatabase;

    private function getJwtToken($email = 'admin@test.com', $password = 'AdminPass123!', $rol = 'ADMIN', $companiaId = null)
    {
        // 1. Registro
        $response = $this->postJson('/api/auth/registro', [
            'nombre' => 'Tester',
            'correo' => $email,
            'contrasena' => $password,
            'rol' => $rol,
            'compania_id' => $companiaId,
        ]);

        $response->assertStatus(201);

        // 2. Login
        $loginResponse = $this->postJson('/api/auth/login', [
            'correo' => $email,
            'contrasena' => $password,
        ]);

        $loginResponse->assertStatus(200);
        return $loginResponse->json('token');
    }

    public function test_auth_perfil_endpoint()
    {
        $token = $this->getJwtToken('perfil@test.com', 'Pass123!', 'USUARIO');

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/auth/perfil');

        $response->assertStatus(200);
        $this->assertEquals('perfil@test.com', $response->json('correo'));
    }

    public function test_company_crud_and_transaccional()
    {
        $adminToken = $this->getJwtToken('admin@test.com', 'AdminPass123!', 'ADMIN');

        // 1. Crear compañía
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->postJson('/api/companias', [
            'nombre' => 'CompTest',
            'direccion' => 'Calle Test',
            'telefono' => '1234567',
        ]);

        $response->assertStatus(201);
        $companyId = $response->json('id');
        $this->assertGreaterThan(0, $companyId);

        // 2. GET by ID
        $getResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->getJson('/api/companias/' . $companyId);

        $getResponse->assertStatus(200);
        $this->assertEquals('CompTest', $getResponse->json('nombre'));

        // 3. UPDATE (PUT)
        $putResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->putJson('/api/companias/' . $companyId, [
            'nombre' => 'CompUpdated',
            'telefono' => '7654321',
        ]);

        $putResponse->assertStatus(200);
        $this->assertEquals('CompUpdated', $putResponse->json('nombre'));

        // 4. DELETE (Admin Only)
        $deleteResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->deleteJson('/api/companias/' . $companyId);

        $deleteResponse->assertStatus(204);

        // 5. Transaccional con empleados (ADMIN)
        $txPayload = [
            'nombre' => 'TxComp',
            'direccion' => 'Dir',
            'telefono' => '1112223',
            'empleados' => [
                [
                    'nombre' => 'Emp1',
                    'apellido' => 'A',
                    'correo' => 'e1@tx.com',
                    'cargo' => 'Dev',
                    'salario' => 1000,
                    'compania_id' => 999,
                ],
                [
                    'nombre' => 'Emp2',
                    'apellido' => 'B',
                    'correo' => 'e2@tx.com',
                    'cargo' => 'QA',
                    'salario' => 2000,
                    'compania_id' => 999,
                ]
            ],
        ];

        $txResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->postJson('/api/companias/con-empleados', $txPayload);

        $txResponse->assertStatus(201);
        $this->assertNotNull($txResponse->json('compania.id'));

        // Verificar que los empleados existen
        $this->assertTrue(Empleado::where('correo', 'e1@tx.com')->exists());
        $this->assertTrue(Empleado::where('correo', 'e2@tx.com')->exists());
    }

    public function test_employee_endpoints_and_policies()
    {
        $adminToken = $this->getJwtToken('admin2@test.com', 'AdminPass456!', 'ADMIN');

        // Crear una compañía
        $compResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->postJson('/api/companias', [
            'nombre' => 'CompPol',
            'direccion' => 'Calle Pol',
            'telefono' => '1234567',
        ]);
        $compResponse->assertStatus(201);
        $compId = $compResponse->json('id');

        // Registrar usuario propietario
        $userToken = $this->getJwtToken('owner@test.com', 'OwnerPass!', 'USUARIO', $compId);

        // Crear empleado usando token del propietario
        $empResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $userToken,
        ])->postJson('/api/empleados', [
            'nombre' => 'Prop',
            'apellido' => 'Owner',
            'correo' => 'prop@test.com',
            'cargo' => 'Dev',
            'salario' => 1500,
            'compania_id' => $compId,
        ]);

        $empResponse->assertStatus(201);
        $empId = $empResponse->json('id');

        // PATCH by owner (should succeed)
        $patchResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $userToken,
        ])->patchJson('/api/empleados/' . $empId, [
            'nombre' => 'PropUpdated',
        ]);
        $patchResponse->assertStatus(200);

        // DELETE by another USUARIO (not owner) should return 403
        // Crear otra compañía para el otro usuario
        $otherCompResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->postJson('/api/companias', [
            'nombre' => 'OtherComp',
            'direccion' => 'Calle Other',
            'telefono' => '7654321',
        ]);
        $otherCompId = $otherCompResponse->json('id');

        $otherUserToken = $this->getJwtToken('other@test.com', 'OtherPass!', 'USUARIO', $otherCompId);

        $delResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $otherUserToken,
        ])->deleteJson('/api/empleados/' . $empId);
        $delResponse->assertStatus(403);

        // ADMIN can delete regardless of ownership
        $adminDelResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->deleteJson('/api/empleados/' . $empId);
        $adminDelResponse->assertStatus(204);
    }

    public function test_error_scenarios()
    {
        // 401 sin token
        $response = $this->getJson('/api/auth/perfil');
        $response->assertStatus(401);

        // 422 al crear compañía con campo vacío
        $adminToken = $this->getJwtToken('admerr@test.com', 'Pass123!', 'ADMIN');
        $badCompResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->postJson('/api/companias', [
            'nombre' => '',
            'direccion' => 'Calle Mala',
            'telefono' => '123',
        ]);
        $badCompResponse->assertStatus(422);
    }

    public function test_rollback_on_duplicate_email_transactional()
    {
        $adminToken = $this->getJwtToken('admin3@test.com', 'AdminPass123!', 'ADMIN');

        // Pre-insertar empleado con correo duplicado
        $comp = Compania::create(['nombre' => 'Pre Corp', 'direccion' => 'Dir', 'telefono' => '1234567']);
        Empleado::create([
            'nombre' => 'Existente',
            'apellido' => 'X',
            'correo' => 'duplicado@t.com',
            'cargo' => 'Dev',
            'salario' => 1000000,
            'compania_id' => $comp->id
        ]);

        // Intentar crear compañía con un empleado que tiene correo duplicado
        $txPayload = [
            'nombre' => 'Rollback Corp',
            'direccion' => 'Calle 2',
            'telefono' => '7654321',
            'empleados' => [
                [
                    'nombre' => 'OK',
                    'apellido' => 'A',
                    'correo' => 'ok@t.com',
                    'cargo' => 'Dev',
                    'salario' => 1000000,
                    'compania_id' => 999,
                ],
                [
                    'nombre' => 'Dup',
                    'apellido' => 'B',
                    'correo' => 'duplicado@t.com',
                    'cargo' => 'QA',
                    'salario' => 2000000,
                    'compania_id' => 999,
                ]
            ],
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->postJson('/api/companias/con-empleados', $txPayload);

        $response->assertStatus(422);
        
        // Verificar que la compañía "Rollback Corp" NO se creó en la base de datos (rollback exitoso)
        $this->assertFalse(Compania::where('nombre', 'Rollback Corp')->exists());
    }

    public function test_rollback_on_negative_salario_transactional()
    {
        $adminToken = $this->getJwtToken('admin4@test.com', 'AdminPass123!', 'ADMIN');

        $txPayload = [
            'nombre' => 'Salario Neg Corp',
            'direccion' => 'Dir',
            'telefono' => '1234567',
            'empleados' => [
                [
                    'nombre' => 'OK',
                    'apellido' => 'A',
                    'correo' => 'salok@t.com',
                    'cargo' => 'Dev',
                    'salario' => 1000000,
                    'compania_id' => 999,
                ],
                [
                    'nombre' => 'Bad',
                    'apellido' => 'B',
                    'correo' => 'salbad@t.com',
                    'cargo' => 'QA',
                    'salario' => -500,
                    'compania_id' => 999,
                ]
            ],
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->postJson('/api/companias/con-empleados', $txPayload);

        $response->assertStatus(422);
        
        // Verificar rollback
        $this->assertFalse(Compania::where('nombre', 'Salario Neg Corp')->exists());
    }

    public function test_bulk_create_and_delete_employees()
    {
        $adminToken = $this->getJwtToken('admin5@test.com', 'AdminPass123!', 'ADMIN');

        $comp = Compania::create(['nombre' => 'Bulk Corp', 'direccion' => 'Dir', 'telefono' => '1234567']);

        // Bulk insert
        $bulkInsertResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->postJson('/api/empleados/lote', [
            ['nombre' => 'B1', 'apellido' => 'A', 'correo' => 'b1@test.com', 'cargo' => 'Dev', 'salario' => 1000000, 'compania_id' => $comp->id],
            ['nombre' => 'B2', 'apellido' => 'B', 'correo' => 'b2@test.com', 'cargo' => 'QA', 'salario' => 2000000, 'compania_id' => $comp->id],
            ['nombre' => 'B3', 'apellido' => 'C', 'correo' => 'b3@test.com', 'cargo' => 'PM', 'salario' => 3000000, 'compania_id' => $comp->id],
        ]);

        $bulkInsertResponse->assertStatus(201);
        $this->assertCount(3, $bulkInsertResponse->json('empleados'));

        $ids = collect($bulkInsertResponse->json('empleados'))->pluck('id')->toArray();

        // Bulk delete
        $bulkDeleteResponse = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminToken,
        ])->deleteJson('/api/empleados/lote', [
            'ids' => $ids
        ]);

        $bulkDeleteResponse->assertStatus(204);

        // Verificar que ya no existen
        $this->assertFalse(Empleado::whereIn('id', $ids)->exists());
    }
}
