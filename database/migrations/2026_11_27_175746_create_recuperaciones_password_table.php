<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recuperaciones_password', function (Blueprint $table) {
            $table->id();

            $table->foreignId('usuario_id')
                ->constrained('usuarios')
                ->cascadeOnDelete();

            $table->string('token_hash', 64)->unique();

            $table->timestamp('expira_at');

            $table->timestamp('usado_at')->nullable();

            $table->timestamps();

            $table->index(['usuario_id', 'expira_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recuperaciones_password');
    }
};
