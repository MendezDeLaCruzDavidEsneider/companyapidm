<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    protected $table = 'usuarios';
    public $timestamps = false;

    protected $fillable = [
        'nombre',
        'correo',
        'contrasena_hash',
        'rol',
        'compania_id',
    ];

    protected $hidden = [
        'contrasena_hash',
    ];

    protected $casts = [
        'compania_id' => 'integer',
        'fecha_creacion' => 'datetime',
    ];

    public function compania()
    {
        return $this->belongsTo(Compania::class, 'compania_id');
    }
}
