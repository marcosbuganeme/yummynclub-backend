<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_list_subscriptions(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/subscriptions');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [],
            ]);
    }

    public function test_user_cannot_create_subscription_without_authentication(): void
    {
        $plan = Plan::factory()->create();

        $response = $this->postJson('/api/v1/subscriptions', [
            'plan_id' => $plan->id,
            'payment_method_id' => 'pm_test_123',
        ]);

        $response->assertStatus(401);
    }

    public function test_user_can_cancel_subscription(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        // Criar uma assinatura mock (em produção, seria criada via Stripe)
        $subscription = $user->subscriptions()->create([
            'name' => 'default',
            'stripe_id' => 'sub_test_123',
            'stripe_status' => 'active',
            'stripe_price' => 'price_test_123',
            'quantity' => 1,
        ]);

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->deleteJson("/api/v1/subscriptions/{$subscription->id}");

        // Pode retornar 200 ou 400 dependendo da implementação
        $response->assertStatus(200);
    }
}
