<?php

namespace Tests\Unit\Gateways;

use App\DTOs\PaymentResultDTO;
use App\Enums\PaymentStatus;
use App\Gateways\CreditCardGateway;
use Tests\TestCase;

class CreditCardGatewayTest extends TestCase
{
    private CreditCardGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payment.gateways.credit_card.api_key'    => 'test_api_key',
            'payment.gateways.credit_card.api_secret' => 'test_api_secret',
            'payment.gateways.credit_card.mode'       => 'sandbox',
            'payment.currency'                        => 'USD',
        ]);

        $this->gateway = new CreditCardGateway();
    }

    /** @test */
    public function it_can_process_payment(): void
    {
        $amount = 100.50;

        $result = $this->gateway->process($amount);

        $this->assertInstanceOf(PaymentResultDTO::class, $result);
        $this->assertInstanceOf(PaymentStatus::class, $result->status);
        $this->assertNotEmpty($result->transactionId);
        $this->assertStringStartsWith('CC-', $result->transactionId);
        $this->assertIsArray($result->gatewayResponse);
    }

    /** @test */
    public function it_returns_successful_payment_status(): void
    {
        $result = $this->gateway->process(50.00);

        $this->assertEquals(PaymentStatus::Successful, $result->status);
    }

    /** @test */
    public function it_generates_unique_transaction_id(): void
    {
        $result1 = $this->gateway->process(10.00);
        $result2 = $this->gateway->process(20.00);

        $this->assertNotEquals($result1->transactionId, $result2->transactionId);
    }

    /** @test */
    public function it_includes_correct_gateway_response_data(): void
    {
        $amount = 75.25;

        $result = $this->gateway->process($amount);

        $this->assertArrayHasKey('gateway', $result->gatewayResponse);
        $this->assertArrayHasKey('amount', $result->gatewayResponse);
        $this->assertArrayHasKey('currency', $result->gatewayResponse);
        $this->assertArrayHasKey('authorized', $result->gatewayResponse);
        $this->assertArrayHasKey('processed_at', $result->gatewayResponse);

        $this->assertEquals('credit_card', $result->gatewayResponse['gateway']);
        $this->assertEquals($amount, $result->gatewayResponse['amount']);
        $this->assertEquals('USD', $result->gatewayResponse['currency']);
        $this->assertTrue($result->gatewayResponse['authorized']);
    }

    /** @test */
    public function it_returns_correct_gateway_name(): void
    {
        $this->assertEquals('credit_card', $this->gateway->getName());
    }

    /** @test */
    public function it_returns_gateway_configuration(): void
    {
        $config = $this->gateway->getConfig();

        $this->assertIsArray($config);
        $this->assertArrayHasKey('api_key', $config);
        $this->assertArrayHasKey('api_secret', $config);
        $this->assertArrayHasKey('mode', $config);

        $this->assertEquals('test_api_key', $config['api_key']);
        $this->assertEquals('test_api_secret', $config['api_secret']);
        $this->assertEquals('sandbox', $config['mode']);
    }

    /** @test */
    public function it_can_process_payment_with_metadata(): void
    {
        $amount   = 100.00;
        $metadata = ['customer_id' => 123, 'invoice_id' => 'INV-001'];

        $result = $this->gateway->process($amount, $metadata);

        $this->assertInstanceOf(PaymentResultDTO::class, $result);
        $this->assertEquals(PaymentStatus::Successful, $result->status);
    }
}
