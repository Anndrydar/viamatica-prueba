<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 007: cuentas importadas pendientes de activacion.
 *
 * - usuarios.activacion_pendiente: false por defecto (seguro por defecto: todo
 *   camino de creacion existente produce cuentas activas; solo la importacion
 *   la marca en true).
 * - recuperaciones_password.tipo: la misma tabla de tokens de un solo uso sirve
 *   para RECUPERACION y ACTIVACION.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->boolean('activacion_pendiente')->default(false)->after('estado');
        });

        Schema::table('recuperaciones_password', function (Blueprint $table) {
            $table->string('tipo', 20)->default('RECUPERACION')->after('usuario_id');
            $table->index(['usuario_id', 'tipo']);
        });
    }

    public function down(): void
    {
        Schema::table('recuperaciones_password', function (Blueprint $table) {
            $table->dropIndex(['usuario_id', 'tipo']);
            $table->dropColumn('tipo');
        });

        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn('activacion_pendiente');
        });
    }
};
