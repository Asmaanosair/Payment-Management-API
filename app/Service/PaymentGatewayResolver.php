<?php

namespace App\Service;

use App\Enums\PaymentMethod;
use App\Gateways\CreditCardGateway;
use App\Gateways\PayPalGateway;
use App\Interface\PaymentGatewayInterface;
use InvalidArgumentException;

class PaymentGatewayResolver
{
    /**
     * Create a new class instance.
     */
    private array $gateways = [
        PaymentMethod::CreditCard->value => CreditCardGateway::class,
        PaymentMethod::PayPal->value     => PayPalGateway::class,
    ];

    public function resolve(PaymentMethod $method): PaymentGatewayInterface
    {
        $gatewayClass = $this->gateways[$method->value]
            ?? throw new InvalidArgumentException("Unsupported payment method: {$method->value}");

        return app($gatewayClass);
    }
}
