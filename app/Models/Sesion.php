<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sesion extends Model
{
    protected $table = 'sesiones';

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'iniciada_at' => 'datetime',
            'ultima_actividad_at' => 'datetime',
            'expira_at' => 'datetime',
            'cerrada_at' => 'datetime',
        ];
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
