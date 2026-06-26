<?php

namespace Tests\Feature\Order;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class UpdateOrderTest extends TestCase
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
    public function authenticated_user_can_update_order_status(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status'  => OrderStatus::Pending,
        ]);

        $updateData = [
            'status' => 'confirmed',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson("/api/orders/{$order->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Order updated successfully.',
            ]);

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'confirmed',
        ]);
    }

    /** @test */
    public function authenticated_user_can_update_order_items(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        OrderItem::factory()->create([
            'order_id'     => $order->id,
            'product_name' => 'Old Product',
            'quantity'     => 1,
            'price'        => 10.00,
        ]);

        $updateData = [
            'items' => [
                [
                    'product_name' => 'New Product',
                    'quantity'     => 2,
                    'price'        => 20.00,
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson("/api/orders/{$order->id}", $updateData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('order_items', [
            'order_id'     => $order->id,
            'product_name' => 'New Product',
            'quantity'     => 2,
            'price'        => 20.00,
        ]);
    }

    /** @test */
    public function authenticated_user_can_update_both_status_and_items(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status'  => OrderStatus::Pending,
        ]);

        $updateData = [
            'status' => 'confirmed',
            'items'  => [
                [
                    'product_name' => 'Updated Product',
                    'quantity'     => 3,
                    'price'        => 15.00,
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson("/api/orders/{$order->id}", $updateData);

        $response->assertStatus(200);

        $this->assertDatabaseHas('orders', [
            'id'     => $order->id,
            'status' => 'confirmed',
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id'     => $order->id,
            'product_name' => 'Updated Product',
        ]);
    }

    /** @test */
    public function updating_non_existent_order_returns_404(): void
    {
        $updateData = [
            'status' => 'confirmed',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson('/api/orders/99999', $updateData);

        $response->assertStatus(404);
    }

    /** @test */
    public function unauthenticated_user_cannot_update_order(): void
    {
        $order = Order::factory()->create();

        $updateData = [
            'status' => 'confirmed',
        ];

        $response = $this->putJson("/api/orders/{$order->id}", $updateData);

        $response->assertStatus(401);
    }

    /** @test */
    public function update_validates_status_value(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);

        $updateData = [
            'status' => 'invalid_status',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson("/api/orders/{$order->id}", $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['status']);
    }

    /** @test */
    public function update_validates_items_array(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);

        $updateData = [
            'items' => 'not_an_array',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson("/api/orders/{$order->id}", $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    /** @test */
    public function update_items_requires_valid_product_data(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);

        $updateData = [
            'items' => [
                [
                    'product_name' => 'Product',
                    // Missing quantity and price
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson("/api/orders/{$order->id}", $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity', 'items.0.price']);
    }
}
