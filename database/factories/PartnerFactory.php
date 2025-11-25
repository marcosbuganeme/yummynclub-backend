<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Partner>
 */
class PartnerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'slug' => fake()->slug(),
            'description' => fake()->paragraph(),
            'category' => fake()->randomElement(['Restaurante', 'Loja', 'Serviço', 'Entretenimento']),
            'email' => fake()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'latitude' => fake()->latitude(-23.5, -23.6),
            'longitude' => fake()->longitude(-46.6, -46.7),
            'qr_code' => fake()->uuid(),
            'qr_code_secret' => fake()->sha256(),
            'is_active' => true,
        ];
    }
}
