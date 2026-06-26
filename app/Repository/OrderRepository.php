<?php

namespace App\Repository;

use App\Enums\OrderStatus;
use App\Interface\OrderInterface;
use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;

class OrderRepository implements OrderInterface
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function paginate(OrderStatus|null $status, int $perPage = 15): LengthAwarePaginator
    {
        return Order::query()
            ->with(['items', 'user'])
            ->when($status, fn($q) => $q->where('status', $status->value))
            ->latest()
            ->paginate($perPage);
    }

    public function findByIdWithItems(int $id): ?Order
    {
        return Order::with(['items', 'user', 'payments'])->find($id);
    }

    public function create(array $data, array $items): Order
    {
        $order = Order::create([
            'user_id' => $data['user_id'],
            'status'  => OrderStatus::Pending,
            'total'   => $this->calculateTotal($items),
        ]);

        $this->syncItems($order, $items);

        return $order->load('items');
    }

    public function update(Order $order, array $data, ?array $items = null): Order
    {
        $order->update([
            'status' => $data['status'] ?? $order->status,
        ]);

        if ($items !== null) {
            $order->items()->delete();
            $this->syncItems($order, $items);
            $order->update(['total' => $this->calculateTotal($items)]);
        }

        return $order->load('items');
    }

    public function delete(Order $order): bool
    {
        return $order->delete();
    }

    private function calculateTotal(array $items): float
    {
        return collect($items)->sum(
            fn(array $item) => $item['price'] * $item['quantity']
        );
    }

    private function syncItems(Order $order, array $items): void
    {
        $order->items()->createMany(
            collect($items)->map(fn(array $item) => [
                'product_name' => $item['product_name'],
                'quantity'     => $item['quantity'],
                'price'        => $item['price'],
                'subtotal'     => $item['price'] * $item['quantity'],
            ])->toArray()
        );
    }
}
