<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // PostgreSQL: Primeiro atualizar valores existentes de 'user' para 'client'
        // Usar raw query para evitar constraint
        DB::statement("UPDATE users SET role = 'client' WHERE role = 'user'");
        
        // Encontrar o nome do tipo enum
        $enumType = DB::selectOne("
            SELECT t.typname 
            FROM pg_type t 
            JOIN pg_enum e ON t.oid = e.enumtypid 
            WHERE e.enumlabel = 'user' 
            LIMIT 1
        ");
        
        if ($enumType) {
            $typeName = $enumType->typname;
            
            // Adicionar 'client' ao enum se não existir
            DB::statement("DO \$\$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_enum WHERE enumlabel = 'client' AND enumtypid = (SELECT oid FROM pg_type WHERE typname = '{$typeName}')) THEN ALTER TYPE {$typeName} ADD VALUE 'client'; END IF; END \$\$");
            
            // Remover 'user' do enum (isso requer recriar o enum, então vamos usar uma abordagem diferente)
            // Vamos alterar a coluna para VARCHAR temporariamente
            DB::statement("ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(20) USING role::text");
            
            // Remover constraint antiga
            DB::statement("ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check");
            
            // Adicionar nova constraint
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('client', 'partner', 'admin'))");
        } else {
            // Se não encontrar enum type, apenas alterar para VARCHAR e adicionar constraint
            DB::statement("ALTER TABLE users ALTER COLUMN role TYPE VARCHAR(20) USING role::text");
            DB::statement("ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check");
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('client', 'partner', 'admin'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reverter: atualizar 'client' para 'user'
        DB::statement("UPDATE users SET role = 'user' WHERE role = 'client'");
        
        DB::statement("ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('user', 'partner', 'admin'))");
    }
};
