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
        Schema::create('validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Usuário que validou
            $table->foreignId('partner_id')->constrained()->onDelete('cascade'); // Parceiro onde foi validado
            $table->foreignId('subscription_id')->nullable()->constrained()->onDelete('set null'); // Assinatura usada
            $table->enum('validation_type', ['qr_code', 'totp', 'cpf']); // Tipo de validação
            $table->string('validation_code')->nullable(); // Código usado na validação
            $table->ipAddress('ip_address')->nullable(); // IP de onde veio a validação
            $table->string('user_agent')->nullable(); // User agent
            $table->decimal('latitude', 10, 8)->nullable(); // Latitude da validação
            $table->decimal('longitude', 11, 8)->nullable(); // Longitude da validação
            $table->enum('status', ['success', 'failed', 'expired'])->default('success'); // Status da validação
            $table->text('failure_reason')->nullable(); // Motivo da falha (se houver)
            $table->timestamp('validated_at'); // Quando foi validado
            $table->timestamps();
            
            $table->index('user_id');
            $table->index('partner_id');
            $table->index('validated_at');
            $table->index(['user_id', 'partner_id', 'validated_at']); // Índice composto para consultas frequentes
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('validations');
    }
};
