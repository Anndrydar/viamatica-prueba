<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesiones', function (Blueprint $table) {
            $table->id();

            $table->foreignId('usuario_id')
                ->constrained('usuarios')
                ->cascadeOnDelete();

            $table->string('token_hash')->unique();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamp('iniciada_at');
            $table->timestamp('ultima_actividad_at')->nullable();
            $table->timestamp('expira_at');
            $table->timestamp('cerrada_at')->nullable();
            $table->string('motivo_cierre')->nullable();

            $table->timestamps();
        });

        DB::statement(
            'CREATE UNIQUE INDEX sesiones_usuario_activa_unique
             ON sesiones (usuario_id)
             WHERE cerrada_at IS NULL'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS sesiones_usuario_activa_unique');

        Schema::dropIfExists('sesiones');
    }
};