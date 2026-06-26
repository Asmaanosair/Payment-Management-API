<?php

namespace App\Gateways;

use App\DTOs\PaymentResultDTO;
use App\Enums\PaymentStatus;
use App\Interface\PaymentGatewayInterface;
use Illuminate\Support\Str;

readonly class CreditCardGateway implements PaymentGatewayInterface
{
    private string $apiKey;
    private string $apiSecret;
    private string $mode;

    public function __construct()
    {
        $this->apiKey    = config('payment.gateways.credit_card.api_key');
        $this->apiSecret = config('payment.gateways.credit_card.api_secret');
        $this->mode      = config('payment.gateways.credit_card.mode', 'sandbox');
    }

    /**
     * @param float $amount
     * @param array $metadata
     * @return PaymentResultDTO
     */
    public function process(float $amount, array $metadata = []): PaymentResultDTO
    {
        $success = true;
        return new PaymentResultDTO(
            status: $success ? PaymentStatus::Successful : PaymentStatus::Failed,
            transactionId: 'CC-' . Str::upper(Str::random(12)),
            gatewayResponse: [
                'gateway'    => $this->getName(),
                'amount'     => $amount,
                'currency'   => config('payment.currency', 'USD'),
                'authorized' => $success,
                'processed_at' => now()->toDateTimeString(),
            ]
        );
    }

    public function getName(): string
    {
        return 'credit_card';
    }

    public function getConfig(): array
    {
        return [
            'api_key'    => $this->apiKey,
            'api_secret' => $this->apiSecret,
            'mode'       => $this->mode,
        ];
    }
}
