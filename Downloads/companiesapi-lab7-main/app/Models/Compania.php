<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Compania extends Model
{
    protected $table = 'companias';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'direccion',
        'telefono',
    ];

    protected $casts = [
        'fecha_creacion' => 'datetime',
    ];

    public function empleados()
    {
        return $this->hasMany(Empleado::class, 'compania_id');
    }
}
