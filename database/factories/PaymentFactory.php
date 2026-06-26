<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id'         => Order::factory(),
            'status'           => PaymentStatus::Pending,
            'method'           => PaymentMethod::CreditCard,
            'amount'           => $this->faker->randomFloat(2, 10, 1000),
            'transaction_id'   => 'TEST-' . Str::upper(Str::random(12)),
            'gateway_response' => [
                'gateway'      => 'test_gateway',
                'authorized'   => true,
                'processed_at' => now()->toDateTimeString(),
            ],
        ];
    }

    /**
     * Indicate that the payment is successful.
     */
    public function successful(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Successful,
        ]);
    }

    /**
     * Indicate that the payment has failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentStatus::Failed,
        ]);
    }

    /**
     * Indicate that the payment uses PayPal.
     */
    public function paypal(): static
    {
        return $this->state(fn (array $attributes) => [
            'method'         => PaymentMethod::PayPal,
            'transaction_id' => 'PP-' . Str::upper(Str::random(12)),
        ]);
    }

    /**
     * Indicate that the payment uses Credit Card.
     */
    public function creditCard(): static
    {
        return $this->state(fn (array $attributes) => [
            'method'         => PaymentMethod::CreditCard,
            'transaction_id' => 'CC-' . Str::upper(Str::random(12)),
        ]);
    }
}
