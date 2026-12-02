<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    public const ADMINISTRADOR = 'Administrador';
    public const USUARIO = 'Usuario';

    protected $table = 'roles';

    protected $fillable = [
        'nombre',
        'descripcion',
    ];

    public function usuarios()
    {
        return $this->belongsToMany(
            User::class,
            'usuario_rol',
            'rol_id',
            'usuario_id'
        )->withTimestamps();
    }

    public function opciones()
    {
        return $this->belongsToMany(
            Opcion::class,
            'rol_opcion',
            'rol_id',
            'opcion_id'
        );
    }
}