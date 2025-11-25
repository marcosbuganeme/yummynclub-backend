<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Usuário que recebe a notificação
            $table->string('type'); // Tipo de notificação (ex: "payment_success", "validation_success")
            $table->string('title'); // Título da notificação
            $table->text('message'); // Mensagem da notificação
            $table->json('data')->nullable(); // Dados adicionais em JSON
            $table->timestamp('read_at')->nullable(); // Quando foi lida
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('read_at');
            $table->index(['user_id', 'read_at']); // Índice composto para notificações não lidas
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
