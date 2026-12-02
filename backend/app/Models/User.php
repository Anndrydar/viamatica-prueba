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
        'activacion_pendiente',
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
            'activacion_pendiente' => 'boolean',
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
        )->withTimestamps(); // registra cuando se asigno cada tipo de usuario
    }

    public function sesiones()
    {
        return $this->hasMany(Sesion::class, 'usuario_id');
    }

    /**
     * Spec 002: tipo de usuario para mostrar. Si tuviera varios roles,
     * Administrador tiene prioridad porque es el que define los permisos.
     */
    public function tipoUsuario(): ?string
    {
        $roles = $this->relationLoaded('roles') ? $this->roles : $this->roles()->get();

        if ($roles->contains('nombre', Role::ADMINISTRADOR)) {
            return Role::ADMINISTRADOR;
        }

        return $roles->first()?->nombre;
    }

    /**
     * Usa la relacion cargada si existe para evitar consultas repetidas.
     */
    public function esAdministrador(): bool
    {
        if ($this->relationLoaded('roles')) {
            return $this->roles->contains('nombre', Role::ADMINISTRADOR);
        }

        return $this->roles()->where('nombre', Role::ADMINISTRADOR)->exists();
    }
}