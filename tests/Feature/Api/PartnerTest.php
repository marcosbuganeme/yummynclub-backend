<?php

namespace Tests\Feature\Api;

use App\Models\User;
use App\Models\Partner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_list_partners(): void
    {
        Partner::factory()->count(5)->create();

        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/partners');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);
    }

    public function test_user_can_filter_partners_by_category(): void
    {
        Partner::factory()->create(['category' => 'Restaurante']);
        Partner::factory()->create(['category' => 'Loja']);

        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/partners?category=Restaurante');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
    }

    public function test_user_can_get_partner_details(): void
    {
        $partner = Partner::factory()->create();

        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson("/api/v1/partners/{$partner->id}");

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'id' => $partner->id,
                    'name' => $partner->name,
                ],
            ]);
    }

    public function test_user_can_list_partner_categories(): void
    {
        Partner::factory()->create(['category' => 'Restaurante']);
        Partner::factory()->create(['category' => 'Loja']);

        $user = User::factory()->create();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/v1/partners/categories');

        $response->assertStatus(200)
            ->assertJsonStructure(['data' => []]);
    }
}
