<?php

namespace Tests\Feature\Payment;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ViewPaymentsTest extends TestCase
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
    public function authenticated_user_can_view_all_payments(): void
    {
        $orders = Order::factory()->count(3)->create(['user_id' => $this->user->id]);

        foreach ($orders as $order) {
            Payment::factory()->create(['order_id' => $order->id]);
        }

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/payments');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'order_id',
                        'status',
                        'method',
                        'amount',
                        'transaction_id',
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
    public function authenticated_user_can_view_payments_for_specific_order(): void
    {
        $order = Order::factory()->confirmed()->create(['user_id' => $this->user->id]);

        Payment::factory()->count(3)->create(['order_id' => $order->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/payments/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'order_id',
                        'status',
                        'method',
                        'amount',
                    ],
                ],
            ]);

        $data = $response->json('data');
        $this->assertCount(3, $data);

        foreach ($data as $payment) {
            $this->assertEquals($order->id, $payment['order_id']);
        }
    }

    /** @test */
    public function unauthenticated_user_cannot_view_payments(): void
    {
        $response = $this->getJson('/api/payments');

        $response->assertStatus(401);
    }

    /** @test */
    public function unauthenticated_user_cannot_view_order_payments(): void
    {
        $order = Order::factory()->create();

        $response = $this->getJson("/api/payments/orders/{$order->id}");

        $response->assertStatus(401);
    }

    /** @test */
    public function payments_list_supports_pagination(): void
    {
        $orders = Order::factory()->count(5)->create(['user_id' => $this->user->id]);

        foreach ($orders as $order) {
            Payment::factory()->count(4)->create(['order_id' => $order->id]);
        }

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/payments?per_page=10');

        $response->assertStatus(200)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 20);

        $this->assertCount(10, $response->json('data'));
    }

    /** @test */
    public function order_payments_list_supports_pagination(): void
    {
        $order = Order::factory()->confirmed()->create(['user_id' => $this->user->id]);

        Payment::factory()->count(15)->create(['order_id' => $order->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/payments/orders/{$order->id}?per_page=5");

        $response->assertStatus(200)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.total', 15);

        $this->assertCount(5, $response->json('data'));
    }

    /** @test */
    public function viewing_payments_for_order_without_payments_returns_empty_array(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/payments/orders/{$order->id}");

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 0);

        $this->assertEmpty($response->json('data'));
    }

    /** @test */
    public function payments_include_gateway_response_data(): void
    {
        $order = Order::factory()->confirmed()->create(['user_id' => $this->user->id]);

        Payment::factory()->create([
            'order_id'         => $order->id,
            'gateway_response' => [
                'gateway'   => 'test_gateway',
                'test_data' => 'test_value',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson("/api/payments/orders/{$order->id}");

        $response->assertStatus(200);

        $payment = $response->json('data.0');
        $this->assertArrayHasKey('gateway_response', $payment);
    }
}
