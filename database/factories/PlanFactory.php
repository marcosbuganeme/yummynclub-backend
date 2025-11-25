<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Plan>
 */
class PlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Plano Mensal', 'Plano Anual', 'Plano Trimestral']),
            'stripe_price_id' => 'price_' . fake()->uuid(),
            'stripe_product_id' => 'prod_' . fake()->uuid(),
            'amount' => fake()->randomFloat(2, 29.90, 299.90),
            'currency' => 'BRL',
            'interval' => fake()->randomElement(['month', 'year']),
            'interval_count' => 1,
            'description' => fake()->sentence(),
            'is_active' => true,
            'features' => [
                'Acesso a todos os parceiros',
                'Validações ilimitadas',
                'Suporte prioritário',
            ],
        ];
    }
}
