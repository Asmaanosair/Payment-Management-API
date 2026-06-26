<?php

namespace App\Interface;

use App\Models\Payment;
use Illuminate\Pagination\LengthAwarePaginator;

interface PaymentInterface
{
    public function allPaginated(int $perPage = 15): LengthAwarePaginator;

    public function findByOrder(int $orderId, int $perPage = 15): LengthAwarePaginator;

    public function create(array $data): Payment;
}
