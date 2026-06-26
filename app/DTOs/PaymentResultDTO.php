<?php

namespace App\DTOs;

use App\Enums\PaymentStatus;

readonly class PaymentResultDTO
{
    /**
     * @param PaymentStatus $status
     * @param string $transactionId
     * @param array $gatewayResponse
     */
    public function __construct(
        public PaymentStatus $status,
        public string        $transactionId,
        public array         $gatewayResponse,
    ) {}
}
