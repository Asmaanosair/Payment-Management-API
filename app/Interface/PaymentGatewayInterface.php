<?php

namespace App\Interface;

use App\DTOs\PaymentResultDTO;

interface PaymentGatewayInterface
{
    /**
     * @param float $amount
     * @param array $metadata
     * @return PaymentResultDTO
     */
    public function process(float $amount, array $metadata = []): PaymentResultDTO;

    /**
     * @return string
     */
    public function getName(): string;

    public function getConfig(): array;
}
