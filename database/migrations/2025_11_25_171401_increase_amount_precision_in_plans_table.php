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
        Schema::table('plans', function (Blueprint $table) {
            // Alterar precisão de decimal(10,2) para decimal(15,2) para suportar valores maiores
            // decimal(15,2) suporta até 999.999.999.999.999,99
            $table->decimal('amount', 15, 2)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            // Reverter para precisão original
            $table->decimal('amount', 10, 2)->change();
        });
    }
};
