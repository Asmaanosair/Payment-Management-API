<?php

namespace App\Service;

use App\Enums\OrderStatus;
use App\Exceptions\CannotDeleteOrderWithPaymentsException;
use App\Interface\OrderInterface;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

readonly class OrderService
{
    public function __construct(
        private OrderInterface $orderRepository,
    ) {}

    /**
     * @param string|null $status
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function listOrders(?string $status, int $perPage = 15): LengthAwarePaginator
    {
        $orderStatus = $status ? OrderStatus::from($status) : null;

        return $this->orderRepository->paginate($orderStatus, $perPage);
    }

    /**
     * @param int $id
     * @return Order|null
     */
    public function findOrder(int $id): ?Order
    {
        return $this->orderRepository->findByIdWithItems($id);
    }

    /**
     * @param int $userId
     * @param array $items
     * @return Order
     */
    public function createOrder(int $userId, array $items): Order
    {
        return $this->orderRepository->create(
            ['user_id' => $userId],
            $items
        );
    }

    /**
     * @param Order $order
     * @param array $data
     * @return Order
     */
    public function updateOrder(Order $order, array $data): Order
    {
        return $this->orderRepository->update($order, $data, $data['items'] ?? null);
    }

    /**
     * @throws CannotDeleteOrderWithPaymentsException
     */
    public function deleteOrder(Order $order): void
    {
        if ($order->hasPayments()) {
            throw new CannotDeleteOrderWithPaymentsException();
        }

        $this->orderRepository->delete($order);
    }

}
