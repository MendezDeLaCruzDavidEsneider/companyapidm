<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Empleado extends Model
{
    protected $table = 'empleados';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'apellido',
        'correo',
        'cargo',
        'salario',
        'compania_id',
    ];

    protected $casts = [
        'salario' => 'double',
        'compania_id' => 'integer',
    ];

    public function compania()
    {
        return $this->belongsTo(Compania::class, 'compania_id');
    }
}
