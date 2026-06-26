<?php

namespace Tests\Feature\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class ProcessPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payment.gateways.credit_card.api_key'    => 'test_key',
            'payment.gateways.credit_card.api_secret' => 'test_secret',
            'payment.gateways.credit_card.mode'       => 'sandbox',
            'payment.currency'                        => 'USD',
        ]);

        $this->user  = User::factory()->create();
        $this->token = JWTAuth::fromUser($this->user);
    }

    /** @test */
    public function authenticated_user_can_process_payment_for_confirmed_order(): void
    {
        $order = Order::factory()->confirmed()->create([
            'user_id' => $this->user->id,
            'total'   => 100.00,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'method'   => PaymentMethod::CreditCard->value,
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments/process', $paymentData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'order_id',
                    'status',
                    'method',
                    'amount',
                    'transaction_id',
                    'order',
                ],
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Payment processed successfully.',
            ]);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'method'   => PaymentMethod::CreditCard->value,
            'amount'   => 100.00,
        ]);
    }

    /** @test */
    public function cannot_process_payment_for_pending_order(): void
    {
        $order = Order::factory()->pending()->create([
            'user_id' => $this->user->id,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'method'   => PaymentMethod::CreditCard->value,
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments/process', $paymentData);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertDatabaseMissing('payments', [
            'order_id' => $order->id,
        ]);
    }

    /** @test */
    public function cannot_process_payment_for_cancelled_order(): void
    {
        $order = Order::factory()->cancelled()->create([
            'user_id' => $this->user->id,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'method'   => PaymentMethod::CreditCard->value,
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments/process', $paymentData);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertDatabaseMissing('payments', [
            'order_id' => $order->id,
        ]);
    }

    /** @test */
    public function can_process_payment_with_paypal(): void
    {
        $order = Order::factory()->confirmed()->create([
            'user_id' => $this->user->id,
            'total'   => 50.00,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'method'   => PaymentMethod::PayPal->value,
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments/process', $paymentData);

        $response->assertStatus(201);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'method'   => PaymentMethod::PayPal->value,
        ]);
    }

    /** @test */
    public function payment_processing_returns_transaction_id(): void
    {
        $order = Order::factory()->confirmed()->create([
            'user_id' => $this->user->id,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'method'   => PaymentMethod::CreditCard->value,
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments/process', $paymentData);

        $response->assertStatus(201);

        $transactionId = $response->json('data.transaction_id');
        $this->assertNotEmpty($transactionId);
        $this->assertStringStartsWith('CC-', $transactionId);
    }

    /** @test */
    public function processing_payment_for_non_existent_order_returns_422(): void
    {
        $paymentData = [
            'order_id' => 99999,
            'method'   => PaymentMethod::CreditCard->value,
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments/process', $paymentData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['order_id']);
    }

    /** @test */
    public function payment_requires_order_id(): void
    {
        $paymentData = [
            'method' => PaymentMethod::CreditCard->value,
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments/process', $paymentData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['order_id']);
    }

    /** @test */
    public function payment_requires_method(): void
    {
        $order = Order::factory()->confirmed()->create([
            'user_id' => $this->user->id,
        ]);

        $paymentData = [
            'order_id' => $order->id,
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments/process', $paymentData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['method']);
    }

    /** @test */
    public function payment_validates_method_value(): void
    {
        $order = Order::factory()->confirmed()->create([
            'user_id' => $this->user->id,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'method'   => 'invalid_method',
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments/process', $paymentData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['method']);
    }

    /** @test */
    public function unauthenticated_user_cannot_process_payment(): void
    {
        $order = Order::factory()->confirmed()->create();

        $paymentData = [
            'order_id' => $order->id,
            'method'   => PaymentMethod::CreditCard->value,
        ];

        $response = $this->postJson('/api/payments/process', $paymentData);

        $response->assertStatus(401);
    }

    /** @test */
    public function payment_amount_matches_order_total(): void
    {
        $orderTotal = 123.45;
        $order      = Order::factory()->confirmed()->create([
            'user_id' => $this->user->id,
            'total'   => $orderTotal,
        ]);

        $paymentData = [
            'order_id' => $order->id,
            'method'   => PaymentMethod::CreditCard->value,
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments/process', $paymentData);

        $response->assertStatus(201);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'amount'   => $orderTotal,
        ]);

        $this->assertEquals($orderTotal, $response->json('data.amount'));
    }
}
