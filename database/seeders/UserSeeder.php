<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Criar usuários com credenciais simples para testes
        // Client
        User::updateOrCreate(
            ['email' => 'client@test.com'],
            [
                'name' => 'client',
                'phone' => '+5511999999991',
                'password' => Hash::make('client'),
                'role' => 'client',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ]
        );

        // Partner
        User::updateOrCreate(
            ['email' => 'partner@test.com'],
            [
                'name' => 'partner',
                'phone' => '+5511888888881',
                'password' => Hash::make('partner'),
                'role' => 'partner',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ]
        );

        // Admin
        User::updateOrCreate(
            ['email' => 'admin@test.com'],
            [
                'name' => 'admin',
                'phone' => '+5511777777771',
                'password' => Hash::make('admin'),
                'role' => 'admin',
                'email_verified_at' => now(),
                'phone_verified_at' => now(),
            ]
        );

        $this->command->info('Usuários de teste criados com sucesso!');
        $this->command->info('');
        $this->command->info('Credenciais de acesso:');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->command->info('CLIENT:');
        $this->command->info('  Email: client@test.com');
        $this->command->info('  Senha: client');
        $this->command->info('');
        $this->command->info('PARTNER:');
        $this->command->info('  Email: partner@test.com');
        $this->command->info('  Senha: partner');
        $this->command->info('');
        $this->command->info('ADMIN:');
        $this->command->info('  Email: admin@test.com');
        $this->command->info('  Senha: admin');
        $this->command->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    }
}
