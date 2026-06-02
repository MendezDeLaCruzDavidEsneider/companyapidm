<?php

namespace Database\Seeders;

use App\Models\Compania;
use App\Models\Empleado;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed de Compañías y Empleados
        if (Compania::count() === 0) {
            $tech = Compania::create([
                'nombre' => 'Tech Solutions S.A.S',
                'direccion' => 'Calle 45 # 10-20, Bogotá',
                'telefono' => '3001234567'
            ]);

            $innovatech = Compania::create([
                'nombre' => 'Innovatech Ltda',
                'direccion' => 'Carrera 15 # 88-64, Medellín',
                'telefono' => '3109876543'
            ]);

            $datacorp = Compania::create([
                'nombre' => 'DataCorp S.A',
                'direccion' => 'Av. El Dorado # 68B-31, Cali',
                'telefono' => '3204567890'
            ]);

            // Empleados de Tech Solutions
            Empleado::create([
                'nombre' => 'Ana',
                'apellido' => 'Gómez',
                'correo' => 'ana.gomez@tech.com',
                'cargo' => 'Desarrolladora Backend',
                'salario' => 3500000,
                'compania_id' => $tech->id
            ]);
            Empleado::create([
                'nombre' => 'Carlos',
                'apellido' => 'Rojas',
                'correo' => 'carlos.rojas@tech.com',
                'cargo' => 'QA Tester',
                'salario' => 2800000,
                'compania_id' => $tech->id
            ]);
            Empleado::create([
                'nombre' => 'María',
                'apellido' => 'López',
                'correo' => 'maria.lopez@tech.com',
                'cargo' => 'DevOps Engineer',
                'salario' => 4000000,
                'compania_id' => $tech->id
            ]);

            // Empleados de Innovatech
            Empleado::create([
                'nombre' => 'Pedro',
                'apellido' => 'Martínez',
                'correo' => 'pedro.martinez@innovatech.com',
                'cargo' => 'Arquitecto de Software',
                'salario' => 5000000,
                'compania_id' => $innovatech->id
            ]);
            Empleado::create([
                'nombre' => 'Laura',
                'apellido' => 'Vargas',
                'correo' => 'laura.vargas@innovatech.com',
                'cargo' => 'Analista de Sistemas',
                'salario' => 3200000,
                'compania_id' => $innovatech->id
            ]);
            Empleado::create([
                'nombre' => 'Diego',
                'apellido' => 'Hernández',
                'correo' => 'diego.hernandez@innovatech.com',
                'cargo' => 'Desarrollador Frontend',
                'salario' => 3800000,
                'compania_id' => $innovatech->id
            ]);
            Empleado::create([
                'nombre' => 'Sofía',
                'apellido' => 'Jiménez',
                'correo' => 'sofia.jimenez@innovatech.com',
                'cargo' => 'Scrum Master',
                'salario' => 3600000,
                'compania_id' => $innovatech->id
            ]);

            // Empleados de DataCorp
            Empleado::create([
                'nombre' => 'Andrés',
                'apellido' => 'Castillo',
                'correo' => 'andres.castillo@datacorp.com',
                'cargo' => 'DBA Senior',
                'salario' => 4200000,
                'compania_id' => $datacorp->id
            ]);
            Empleado::create([
                'nombre' => 'Valentina',
                'apellido' => 'Moreno',
                'correo' => 'valentina.moreno@datacorp.com',
                'cargo' => 'Data Engineer',
                'salario' => 4500000,
                'compania_id' => $datacorp->id
            ]);
            Empleado::create([
                'nombre' => 'Julián',
                'apellido' => 'Torres',
                'correo' => 'julian.torres@datacorp.com',
                'cargo' => 'ML Engineer',
                'salario' => 5500000,
                'compania_id' => $datacorp->id
            ]);
        }

        // 2. Seed de Usuario Administrador
        if (Usuario::count() === 0) {
            Usuario::create([
                'nombre' => 'Administrador Global',
                'correo' => 'admin@companies.com',
                'contrasena_hash' => Hash::make('Admin123*'),
                'rol' => 'ADMIN',
                'compania_id' => null,
            ]);
        }
    }
}
