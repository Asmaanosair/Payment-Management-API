<?php

namespace App\Interface;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Pagination\LengthAwarePaginator;

interface OrderInterface
{
    /**
     * @param OrderStatus|null $status
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function paginate(?OrderStatus $status, int $perPage = 15): LengthAwarePaginator;

    /**
     * @param int $id
     * @return Order|null
     */
    public function findByIdWithItems(int $id): ?Order;

    /**
     * @param array $data
     * @param array $items
     * @return Order
     */
    public function create(array $data, array $items): Order;

    /**
     * @param Order $order
     * @param array $data
     * @param array|null $items
     * @return Order
     */
    public function update(Order $order, array $data, ?array $items = null): Order;

    /**
     * @param Order $order
     * @return bool
     */
    public function delete(Order $order): bool;
}
