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
        // Tabela para verificação de email
        Schema::create('email_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('email');
            $table->string('code', 6); // Código de 6 dígitos
            $table->timestamp('expires_at'); // Expiração do código
            $table->timestamp('verified_at')->nullable(); // Quando foi verificado
            $table->ipAddress('ip_address')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'email']);
            $table->index('expires_at');
        });
        
        // Tabela para verificação de telefone (SMS)
        Schema::create('phone_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('phone');
            $table->string('code', 6); // Código de 6 dígitos
            $table->timestamp('expires_at'); // Expiração do código
            $table->timestamp('verified_at')->nullable(); // Quando foi verificado
            $table->ipAddress('ip_address')->nullable();
            $table->integer('attempts')->default(0); // Tentativas de verificação
            $table->timestamps();
            
            $table->index(['user_id', 'phone']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('phone_verifications');
        Schema::dropIfExists('email_verifications');
    }
};
