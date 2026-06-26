<?php

namespace App\Gateways;

use App\DTOs\PaymentResultDTO;
use App\Enums\PaymentStatus;
use App\Interface\PaymentGatewayInterface;
use Illuminate\Support\Str;

readonly class PayPalGateway implements PaymentGatewayInterface
{
    private string $apiKey;
    private string $apiSecret;
    private string $mode;

    public function __construct()
    {
        $this->apiKey    = config('payment.gateways.paypal.client_id');
        $this->apiSecret = config('payment.gateways.paypal.client_secret');
        $this->mode      = config('payment.gateways.paypal.mode', 'sandbox');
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
            transactionId: 'PP-' . Str::upper(Str::random(12)),
            gatewayResponse: [
                'gateway'      => $this->getName(),
                'amount'       => $amount,
                'currency'     => config('payment.currency', 'USD'),
                'payer_email'  => $metadata['email'] ?? null,
                'approved'     => $success,
                'processed_at' => now()->toDateTimeString(),
            ]
        );
    }

    public function getName(): string
    {
        return 'paypal';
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
