<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $table = 'usuarios';

    protected $fillable = [
        'persona_id',
        'username',
        'email',
        'password',
        'estado',
        'intentos_fallidos',
        'bloqueado_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'estado' => 'boolean',
            'bloqueado_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function persona()
    {
        return $this->belongsTo(Persona::class);
    }

    public function roles()
    {
        return $this->belongsToMany(
            Role::class,
            'usuario_rol',
            'usuario_id',
            'rol_id'
        );
    }
}