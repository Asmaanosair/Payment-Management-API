<?php

namespace App\Repository;

use App\Interface\PaymentInterface;
use App\Models\Payment;
use Illuminate\Pagination\LengthAwarePaginator;

class PaymentRepository implements PaymentInterface
{
    public function allPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return Payment::with('order')
            ->latest()
            ->paginate($perPage);
    }

    public function findByOrder(int $orderId, int $perPage = 15): LengthAwarePaginator
    {
        return Payment::with('order')
            ->where('order_id', $orderId)
            ->latest()
            ->paginate($perPage);
    }

    public function create(array $data): Payment
    {
        return Payment::create($data);
    }
}
