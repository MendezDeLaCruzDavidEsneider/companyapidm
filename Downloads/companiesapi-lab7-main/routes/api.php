<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompaniaController;
use App\Http\Controllers\EmpleadoController;
use Illuminate\Support\Facades\Route;

// Rutas públicas de Autenticación
Route::post('/auth/registro', [AuthController::class, 'registro']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Rutas protegidas
Route::middleware(['auth.jwt'])->group(function () {
    Route::get('/auth/perfil', [AuthController::class, 'perfil']);

    // Compañías
    Route::prefix('companias')->group(function () {
        Route::get('/', [CompaniaController::class, 'index'])->middleware('role:ADMIN,USUARIO');
        Route::post('/', [CompaniaController::class, 'store'])->middleware('role:ADMIN,USUARIO');
        Route::post('/con-empleados', [CompaniaController::class, 'storeConEmpleados'])->middleware('role:ADMIN');
        Route::get('/{id}', [CompaniaController::class, 'show'])->middleware('role:ADMIN,USUARIO');
        Route::put('/{id}', [CompaniaController::class, 'update'])->middleware('role:ADMIN,USUARIO');
        Route::delete('/{id}', [CompaniaController::class, 'destroy'])->middleware('role:ADMIN');
        Route::get('/{id}/empleados', [CompaniaController::class, 'empleados'])->middleware('role:ADMIN,USUARIO');
    });

    // Empleados
    Route::prefix('empleados')->group(function () {
        Route::get('/', [EmpleadoController::class, 'index'])->middleware('role:ADMIN,USUARIO');
        Route::post('/', [EmpleadoController::class, 'store'])->middleware('role:ADMIN,USUARIO');
        Route::post('/lote', [EmpleadoController::class, 'storeLote'])->middleware('role:ADMIN,USUARIO');
        Route::delete('/lote', [EmpleadoController::class, 'destroyLote'])->middleware('role:ADMIN');
        Route::get('/{id}', [EmpleadoController::class, 'show'])->middleware('role:ADMIN,USUARIO');
        Route::put('/{id}', [EmpleadoController::class, 'update'])->middleware(['role:ADMIN,USUARIO', 'ownership']);
        Route::patch('/{id}', [EmpleadoController::class, 'patch'])->middleware(['role:ADMIN,USUARIO', 'ownership']);
        Route::delete('/{id}', [EmpleadoController::class, 'destroy'])->middleware(['role:ADMIN,USUARIO', 'ownership']);
    });
});
