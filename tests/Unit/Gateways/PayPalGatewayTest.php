<?php

namespace Tests\Unit\Gateways;

use App\DTOs\PaymentResultDTO;
use App\Enums\PaymentStatus;
use App\Gateways\PayPalGateway;
use Tests\TestCase;

class PayPalGatewayTest extends TestCase
{
    private PayPalGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payment.gateways.paypal.client_id'     => 'test_api_key',
            'payment.gateways.paypal.client_secret' => 'test_api_secret',
            'payment.gateways.paypal.mode'          => 'sandbox',
            'payment.currency'                      => 'USD',
        ]);

        $this->gateway = new PayPalGateway();
    }

    /** @test */
    public function it_can_process_payment(): void
    {
        $amount = 100.50;

        $result = $this->gateway->process($amount);

        $this->assertInstanceOf(PaymentResultDTO::class, $result);
        $this->assertInstanceOf(PaymentStatus::class, $result->status);
        $this->assertNotEmpty($result->transactionId);
        $this->assertStringStartsWith('PP-', $result->transactionId);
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
        $this->assertArrayHasKey('approved', $result->gatewayResponse);
        $this->assertArrayHasKey('processed_at', $result->gatewayResponse);

        $this->assertEquals('paypal', $result->gatewayResponse['gateway']);
        $this->assertEquals($amount, $result->gatewayResponse['amount']);
        $this->assertEquals('USD', $result->gatewayResponse['currency']);
        $this->assertTrue($result->gatewayResponse['approved']);
    }

    /** @test */
    public function it_returns_correct_gateway_name(): void
    {
        $this->assertEquals('paypal', $this->gateway->getName());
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
        $metadata = ['email' => 'customer@example.com'];

        $result = $this->gateway->process($amount, $metadata);

        $this->assertInstanceOf(PaymentResultDTO::class, $result);
        $this->assertEquals(PaymentStatus::Successful, $result->status);
        $this->assertArrayHasKey('payer_email', $result->gatewayResponse);
        $this->assertEquals('customer@example.com', $result->gatewayResponse['payer_email']);
    }

    /** @test */
    public function it_handles_metadata_without_email(): void
    {
        $amount   = 100.00;
        $metadata = ['order_id' => 123];

        $result = $this->gateway->process($amount, $metadata);

        $this->assertInstanceOf(PaymentResultDTO::class, $result);
        $this->assertArrayHasKey('payer_email', $result->gatewayResponse);
        $this->assertNull($result->gatewayResponse['payer_email']);
    }
}
