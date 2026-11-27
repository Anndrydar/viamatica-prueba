<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditorias', function (Blueprint $table) {
            $table->id();

            $table->foreignId('actor_usuario_id')
                ->nullable()
                ->constrained('usuarios')
                ->nullOnDelete();

            $table->foreignId('usuario_afectado_id')
                ->nullable()
                ->constrained('usuarios')
                ->nullOnDelete();

            $table->string('accion', 100);
            $table->string('entidad', 100)->nullable();
            $table->string('entidad_id', 100)->nullable();
            $table->string('resultado', 30);
            $table->text('descripcion')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index(['accion', 'created_at']);
            $table->index(['actor_usuario_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditorias');
    }
};