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
        Schema::table('partners', function (Blueprint $table) {
            // Campos de endereço detalhado
            $table->string('street')->nullable()->after('address'); // Rua/Logradouro
            $table->string('street_number')->nullable()->after('street'); // Número
            $table->string('neighborhood')->nullable()->after('street_number'); // Bairro
            $table->string('city')->nullable()->after('neighborhood'); // Cidade
            $table->string('state', 2)->nullable()->after('city'); // Estado (UF) - 2 caracteres
            $table->string('postal_code', 10)->nullable()->after('state'); // CEP
            $table->string('complement')->nullable()->after('postal_code'); // Complemento
            $table->text('reference_points')->nullable()->after('complement'); // Pontos de referência
            $table->string('formatted_address')->nullable()->after('reference_points'); // Endereço formatado completo
            $table->string('place_id')->nullable()->after('formatted_address'); // Google Place ID
            $table->json('address_components')->nullable()->after('place_id'); // Componentes completos do endereço (backup)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropColumn([
                'street',
                'street_number',
                'neighborhood',
                'city',
                'state',
                'postal_code',
                'complement',
                'reference_points',
                'formatted_address',
                'place_id',
                'address_components',
            ]);
        });
    }
};
