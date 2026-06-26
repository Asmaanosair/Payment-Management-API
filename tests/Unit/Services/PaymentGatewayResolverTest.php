<?php

namespace Tests\Unit\Services;

use App\Enums\PaymentMethod;
use App\Gateways\CreditCardGateway;
use App\Gateways\PayPalGateway;
use App\Interface\PaymentGatewayInterface;
use App\Service\PaymentGatewayResolver;
use InvalidArgumentException;
use Tests\TestCase;

class PaymentGatewayResolverTest extends TestCase
{
    private PaymentGatewayResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payment.gateways.credit_card.api_key'    => 'test_key',
            'payment.gateways.credit_card.api_secret' => 'test_secret',
            'payment.gateways.credit_card.mode'       => 'sandbox',
            'payment.gateways.paypal.client_id'       => 'test_client_id',
            'payment.gateways.paypal.client_secret'   => 'test_client_secret',
            'payment.gateways.paypal.mode'            => 'sandbox',
        ]);

        $this->resolver = new PaymentGatewayResolver();
    }

    /** @test */
    public function it_can_resolve_credit_card_gateway(): void
    {
        $gateway = $this->resolver->resolve(PaymentMethod::CreditCard);

        $this->assertInstanceOf(PaymentGatewayInterface::class, $gateway);
        $this->assertInstanceOf(CreditCardGateway::class, $gateway);
    }

    /** @test */
    public function it_can_resolve_paypal_gateway(): void
    {
        $gateway = $this->resolver->resolve(PaymentMethod::PayPal);

        $this->assertInstanceOf(PaymentGatewayInterface::class, $gateway);
        $this->assertInstanceOf(PayPalGateway::class, $gateway);
    }

    /** @test */
    public function resolved_gateway_implements_correct_interface(): void
    {
        $gateway = $this->resolver->resolve(PaymentMethod::CreditCard);

        $this->assertTrue(method_exists($gateway, 'process'));
        $this->assertTrue(method_exists($gateway, 'getName'));
        $this->assertTrue(method_exists($gateway, 'getConfig'));
    }

    /** @test */
    public function it_returns_different_instances_for_different_methods(): void
    {
        $creditCardGateway = $this->resolver->resolve(PaymentMethod::CreditCard);
        $paypalGateway     = $this->resolver->resolve(PaymentMethod::PayPal);

        $this->assertNotEquals(get_class($creditCardGateway), get_class($paypalGateway));
    }
}
