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
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Nome do plano (ex: "Mensal", "Anual")
            $table->string('stripe_price_id')->nullable(); // ID do preço no Stripe
            $table->string('stripe_product_id')->nullable(); // ID do produto no Stripe
            $table->decimal('amount', 10, 2); // Valor do plano
            $table->string('currency', 3)->default('BRL'); // Moeda
            $table->enum('interval', ['month', 'year']); // Intervalo de cobrança
            $table->integer('interval_count')->default(1); // Quantidade de intervalos
            $table->text('description')->nullable(); // Descrição do plano
            $table->boolean('is_active')->default(true); // Plano ativo
            $table->json('features')->nullable(); // Features do plano em JSON
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
