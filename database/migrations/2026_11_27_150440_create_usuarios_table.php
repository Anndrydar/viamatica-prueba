<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {
            $table->id();

            $table->foreignId('persona_id')
                ->unique()
                ->constrained('personas')
                ->cascadeOnDelete();

            $table->string('username', 20)->unique();
            $table->string('email')->unique();
            $table->string('password');

            $table->boolean('estado')->default(true);

            $table->smallInteger('intentos_fallidos')->default(0);
            $table->timestamp('bloqueado_at')->nullable();
            $table->timestamp('last_login_at')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};