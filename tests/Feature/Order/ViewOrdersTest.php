<?php

namespace Tests\Feature\Order;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ViewOrdersTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user  = User::factory()->create();
        $this->token = JWTAuth::fromUser($this->user);
    }

    /** @test */
    public function authenticated_user_can_view_all_orders(): void
    {
        Order::factory()->count(3)->create(['user_id' => $this->user->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'status',
                        'total',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'total',
                    'per_page',
                ],
            ]);
    }

    /** @test */
    public function authenticated_user_can_view_single_order(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        OrderItem::factory()->count(2)->create(['order_id' => $order->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'status',
                    'total',
                    'items',
                ],
            ])
            ->assertJson([
                'data' => [
                    'id' => $order->id,
                ],
            ]);
    }

    /** @test */
    public function authenticated_user_can_filter_orders_by_status(): void
    {
        Order::factory()->count(2)->create([
            'user_id' => $this->user->id,
            'status'  => OrderStatus::Pending,
        ]);

        Order::factory()->count(3)->create([
            'user_id' => $this->user->id,
            'status'  => OrderStatus::Confirmed,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/orders?status=confirmed');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(3, $data);

        foreach ($data as $order) {
            $this->assertEquals('confirmed', $order['status']);
        }
    }

    /** @test */
    public function unauthenticated_user_cannot_view_orders(): void
    {
        $response = $this->getJson('/api/orders');

        $response->assertStatus(401);
    }

    /** @test */
    public function viewing_non_existent_order_returns_404(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/orders/99999');

        $response->assertStatus(404);
    }

    /** @test */
    public function orders_list_supports_pagination(): void
    {
        Order::factory()->count(20)->create(['user_id' => $this->user->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/orders?per_page=5');

        $response->assertStatus(200)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.total', 20);

        $this->assertCount(5, $response->json('data'));
    }
}
