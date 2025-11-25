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
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Nome do parceiro
            $table->string('slug')->unique(); // Slug único para URL
            $table->text('description')->nullable(); // Descrição do parceiro
            $table->string('category'); // Categoria (ex: "Restaurante", "Loja")
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable(); // Endereço completo
            $table->decimal('latitude', 10, 8)->nullable(); // Latitude para geolocalização
            $table->decimal('longitude', 11, 8)->nullable(); // Longitude para geolocalização
            $table->string('qr_code')->unique(); // QR Code único do parceiro
            $table->string('qr_code_secret'); // Secret para QR Code dinâmico
            $table->timestamp('qr_code_expires_at')->nullable(); // Expiração do QR Code
            $table->json('validation_rules')->nullable(); // Regras de validação (ex: limite diário)
            $table->boolean('is_active')->default(true); // Parceiro ativo
            $table->string('logo_url')->nullable(); // URL do logo
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['latitude', 'longitude']); // Índice para busca geográfica
            $table->index('category');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
