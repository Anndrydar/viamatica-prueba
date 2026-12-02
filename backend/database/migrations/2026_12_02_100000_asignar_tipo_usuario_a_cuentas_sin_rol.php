<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Spec 002 (RF-1): toda cuenta tiene un tipo de usuario.
 * Migracion de datos idempotente: asigna "Usuario" solo a las cuentas sin rol.
 * Ejecutarla varias veces produce el mismo resultado.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rolId = DB::table('roles')->where('nombre', 'Usuario')->value('id')
            ?? DB::table('roles')->insertGetId([
                'nombre' => 'Usuario',
                'descripcion' => 'Usuario comun',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

        // INSERT ... SELECT: una sola sentencia, sin cargar usuarios en memoria.
        DB::statement(
            'INSERT INTO usuario_rol (usuario_id, rol_id, created_at, updated_at)
             SELECT u.id, ?, NOW(), NOW()
             FROM usuarios u
             WHERE NOT EXISTS (SELECT 1 FROM usuario_rol ur WHERE ur.usuario_id = u.id)',
            [$rolId]
        );
    }

    public function down(): void
    {
        // No se revierte: no es posible distinguir las asignaciones hechas aqui
        // de las legitimas, y quitar el tipo dejaria cuentas sin permisos.
    }
};
