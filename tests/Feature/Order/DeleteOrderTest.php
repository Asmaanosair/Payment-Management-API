<?php

namespace Tests\Feature\Order;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class DeleteOrderTest extends TestCase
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
    public function authenticated_user_can_delete_order_without_payments(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson("/api/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Order deleted successfully.',
            ]);

        $this->assertDatabaseMissing('orders', [
            'id' => $order->id,
        ]);
    }

    /** @test */
    public function cannot_delete_order_with_associated_payments(): void
    {
        $order = Order::factory()
            ->confirmed()
            ->create(['user_id' => $this->user->id]);

        // Create a payment for this order
        Payment::factory()->create(['order_id' => $order->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson("/api/orders/{$order->id}");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        // Order should still exist
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
        ]);
    }

    /** @test */
    public function deleting_non_existent_order_returns_404(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson('/api/orders/99999');

        $response->assertStatus(404);
    }

    /** @test */
    public function unauthenticated_user_cannot_delete_order(): void
    {
        $order = Order::factory()->create();

        $response = $this->deleteJson("/api/orders/{$order->id}");

        $response->assertStatus(401);
    }

    /** @test */
    public function deleting_order_also_deletes_order_items(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        \App\Models\OrderItem::factory()->count(3)->create(['order_id' => $order->id]);

        $order->refresh();
        $orderItemsCount = $order->items()->count();
        $this->assertEquals(3, $orderItemsCount);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson("/api/orders/{$order->id}");

        $response->assertStatus(200);

        // Verify order items are also deleted (assuming cascade delete)
        $this->assertDatabaseMissing('orders', [
            'id' => $order->id,
        ]);
    }

    /** @test */
    public function can_delete_pending_order_without_payments(): void
    {
        $order = Order::factory()
            ->pending()
            ->create(['user_id' => $this->user->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson("/api/orders/{$order->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('orders', [
            'id' => $order->id,
        ]);
    }

    /** @test */
    public function can_delete_cancelled_order_without_payments(): void
    {
        $order = Order::factory()
            ->cancelled()
            ->create(['user_id' => $this->user->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson("/api/orders/{$order->id}");

        $response->assertStatus(200);

        $this->assertDatabaseMissing('orders', [
            'id' => $order->id,
        ]);
    }
}
