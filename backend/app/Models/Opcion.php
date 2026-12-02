<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Opcion extends Model
{
    protected $table = 'opciones';

    protected $fillable = [
        'nombre',
        'descripcion',
        'url',
        'icono',
        'parent_id',
        'orden',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'estado' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function roles()
    {
        return $this->belongsToMany(
            Role::class,
            'rol_opcion',
            'opcion_id',
            'rol_id'
        );
    }

    public function padre()
    {
        return $this->belongsTo(Opcion::class, 'parent_id');
    }

    public function hijos()
    {
        return $this->hasMany(Opcion::class, 'parent_id');
    }
}