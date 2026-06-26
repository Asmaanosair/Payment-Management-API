<?php

namespace App\Service;

use App\Enums\PaymentMethod;
use App\Exceptions\OrderNotConfirmedException;
use App\Interface\PaymentInterface;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Pagination\LengthAwarePaginator;

readonly class PaymentService
{
    public function __construct(
        private PaymentInterface $paymentRepository,
        private PaymentGatewayResolver     $gatewayResolver,
    ) {}

    public function getAllPayments(int $perPage = 15): LengthAwarePaginator
    {
        return $this->paymentRepository->allPaginated($perPage);
    }

    public function getOrderPayments(int $orderId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->paymentRepository->findByOrder($orderId, $perPage);
    }

    /**
     * @throws OrderNotConfirmedException
     */
    public function processPayment(Order $order, string $method): Payment
    {
        if (! $order->isConfirmed()) {
            throw new OrderNotConfirmedException();
        }

        $paymentMethod = PaymentMethod::from($method);
        $gateway       = $this->gatewayResolver->resolve($paymentMethod);
        $result        = $gateway->process((float) $order->total);

        return $this->paymentRepository->create([
            'order_id'         => $order->id,
            'method'           => $paymentMethod->value,
            'status'           => $result->status->value,
            'amount'           => $order->total,
            'transaction_id'   => $result->transactionId,
            'gateway_response' => $result->gatewayResponse,
        ]);
    }
}
