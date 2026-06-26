<?php

namespace Tests\Feature\Order;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Tests\TestCase;

class CreateOrderTest extends TestCase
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
    public function authenticated_user_can_create_order(): void
    {
        $orderData = [
            'items' => [
                [
                    'product_name' => 'Product 1',
                    'quantity'     => 2,
                    'price'        => 50.00,
                ],
                [
                    'product_name' => 'Product 2',
                    'quantity'     => 1,
                    'price'        => 30.00,
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'id',
                    'status',
                    'total',
                    'items',
                ],
            ]);

        $this->assertDatabaseHas('orders', [
            'user_id' => $this->user->id,
            'status'  => 'pending',
            'total'   => 130.00, // (2 * 50) + (1 * 30)
        ]);

        $this->assertDatabaseHas('order_items', [
            'product_name' => 'Product 1',
            'quantity'     => 2,
            'price'        => 50.00,
            'subtotal'     => 100.00,
        ]);
    }

    /** @test */
    public function unauthenticated_user_cannot_create_order(): void
    {
        $orderData = [
            'items' => [
                [
                    'product_name' => 'Product 1',
                    'quantity'     => 2,
                    'price'        => 50.00,
                ],
            ],
        ];

        $response = $this->postJson('/api/orders', $orderData);

        $response->assertStatus(401);
    }

    /** @test */
    public function order_requires_items(): void
    {
        $orderData = [];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    /** @test */
    public function order_requires_at_least_one_item(): void
    {
        $orderData = [
            'items' => [],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    /** @test */
    public function order_item_requires_product_name(): void
    {
        $orderData = [
            'items' => [
                [
                    'quantity' => 2,
                    'price'    => 50.00,
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.product_name']);
    }

    /** @test */
    public function order_item_requires_quantity(): void
    {
        $orderData = [
            'items' => [
                [
                    'product_name' => 'Product 1',
                    'price'        => 50.00,
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity']);
    }

    /** @test */
    public function order_item_requires_price(): void
    {
        $orderData = [
            'items' => [
                [
                    'product_name' => 'Product 1',
                    'quantity'     => 2,
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.price']);
    }

    /** @test */
    public function order_item_quantity_must_be_at_least_one(): void
    {
        $orderData = [
            'items' => [
                [
                    'product_name' => 'Product 1',
                    'quantity'     => 0,
                    'price'        => 50.00,
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.quantity']);
    }

    /** @test */
    public function order_item_price_must_be_positive(): void
    {
        $orderData = [
            'items' => [
                [
                    'product_name' => 'Product 1',
                    'quantity'     => 2,
                    'price'        => 0,
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items.0.price']);
    }

    /** @test */
    public function order_calculates_total_correctly(): void
    {
        $orderData = [
            'items' => [
                [
                    'product_name' => 'Product 1',
                    'quantity'     => 3,
                    'price'        => 25.50,
                ],
                [
                    'product_name' => 'Product 2',
                    'quantity'     => 2,
                    'price'        => 15.75,
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/orders', $orderData);

        $response->assertStatus(201);

        $expectedTotal = (3 * 25.50) + (2 * 15.75); // 76.50 + 31.50 = 108.00

        $this->assertDatabaseHas('orders', [
            'user_id' => $this->user->id,
            'total'   => $expectedTotal,
        ]);
    }
}
