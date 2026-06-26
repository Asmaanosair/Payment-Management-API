<?php

namespace Tests\Unit\Models;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function order_belongs_to_user(): void
    {
        $user  = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $user->id]);

        $this->assertInstanceOf(User::class, $order->user);
        $this->assertEquals($user->id, $order->user->id);
    }

    /** @test */
    public function order_has_many_items(): void
    {
        $order = Order::factory()->create();
        \App\Models\OrderItem::factory()->count(3)->create(['order_id' => $order->id]);

        $order->refresh();

        $this->assertCount(3, $order->items);
    }

    /** @test */
    public function order_has_many_payments(): void
    {
        $order = Order::factory()->confirmed()->create();

        Payment::factory()->count(2)->create(['order_id' => $order->id]);

        $order->refresh();

        $this->assertCount(2, $order->payments);
    }

    /** @test */
    public function has_payments_returns_true_when_order_has_payments(): void
    {
        $order = Order::factory()->confirmed()->create();

        Payment::factory()->create(['order_id' => $order->id]);

        $this->assertTrue($order->hasPayments());
    }

    /** @test */
    public function has_payments_returns_false_when_order_has_no_payments(): void
    {
        $order = Order::factory()->create();

        $this->assertFalse($order->hasPayments());
    }

    /** @test */
    public function is_confirmed_returns_true_for_confirmed_order(): void
    {
        $order = Order::factory()->confirmed()->create();

        $this->assertTrue($order->isConfirmed());
    }

    /** @test */
    public function is_confirmed_returns_false_for_pending_order(): void
    {
        $order = Order::factory()->pending()->create();

        $this->assertFalse($order->isConfirmed());
    }

    /** @test */
    public function is_confirmed_returns_false_for_cancelled_order(): void
    {
        $order = Order::factory()->cancelled()->create();

        $this->assertFalse($order->isConfirmed());
    }

    /** @test */
    public function order_status_is_cast_to_enum(): void
    {
        $order = Order::factory()->confirmed()->create();

        $this->assertInstanceOf(OrderStatus::class, $order->status);
        $this->assertEquals(OrderStatus::Confirmed, $order->status);
    }

    /** @test */
    public function order_total_is_cast_to_decimal(): void
    {
        $order = Order::factory()->create(['total' => 123.456]);

        $this->assertEquals('123.46', $order->total);
    }
}
