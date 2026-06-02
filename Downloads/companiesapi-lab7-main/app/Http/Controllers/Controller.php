<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    protected function validateRequest(array $data, array $rules, array $customMessages = [])
    {
        $defaultMessages = [
            'required' => 'El campo es obligatorio',
            'email' => 'Formato de correo electrónico inválido',
            'min' => 'Debe tener al menos :min caracteres',
            'max' => 'No debe exceder :max caracteres',
            'numeric' => 'Debe contener únicamente dígitos numéricos',
            'in' => 'Debe ser uno de los siguientes valores: :values',
            'gt' => 'Debe ser mayor que :gt',
            'regex' => 'Debe contener únicamente dígitos numéricos',
        ];

        // Specific overrides to match Go validator messages precisely
        $specificMessages = [
            'nombre.min' => 'Debe tener al menos 3 caracteres',
            'contrasena.min' => 'Debe tener al menos 6 caracteres',
            'telefono.min' => 'Debe tener al menos 7 caracteres',
            'telefono.max' => 'No debe exceder 15 caracteres',
            'telefono.numeric' => 'Debe contener únicamente dígitos numéricos',
            'rol.in' => 'Debe ser uno de los siguientes valores: ADMIN, USUARIO',
            'salario.gt' => 'Debe ser mayor que 0',
            'empleados.min' => 'Debe proveer al menos un empleado',
        ];

        $messages = array_merge($defaultMessages, $specificMessages, $customMessages);
        
        $validator = Validator::make($data, $rules, $messages);
        
        if ($validator->fails()) {
            $errors = [];
            foreach ($validator->errors()->toArray() as $field => $details) {
                // If it is in format "0.nombre" or "empleados.0.nombre", we clean it to "nombre"
                // Go's structural validation inside loop processes single structs so the fields are "nombre", "correo", etc.
                $parts = explode('.', $field);
                $cleanField = end($parts);
                
                foreach ($details as $detail) {
                    $errors[] = [
                        'campo' => $cleanField,
                        'detalle' => $detail
                    ];
                }
            }
            
            throw new ValidationException($validator, response()->json([
                'mensaje' => 'Error de validación',
                'errores' => $errors
            ], 422));
        }
    }

    protected function businessValidationError(string $field, string $detail)
    {
        $validator = Validator::make([], []);
        throw new ValidationException($validator, response()->json([
            'mensaje' => 'Error de validación de negocio',
            'errores' => [
                [
                    'campo' => $field,
                    'detalle' => $detail
                ]
            ]
        ], 422));
    }
}
