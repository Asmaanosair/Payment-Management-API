<?php

namespace App\Http\Controllers\API\Payment;

use App\Exceptions\OrderNotConfirmedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\ProcessPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Service\OrderService;
use App\Service\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProcessPaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly OrderService   $orderService,
    ) {}

    public function __invoke(ProcessPaymentRequest $request): JsonResponse
    {
        $order = $this->orderService->findOrder($request->validated('order_id'));

        if (! $order) {
            return $this->notFound('Order not found.');
        }

        try {
            $payment = $this->paymentService->processPayment($order, $request->validated('method'));
        } catch (OrderNotConfirmedException $e) {
            return $this->unprocessable($e->getMessage());
        }

        return $this->created(
            new PaymentResource($payment->load('order')),
            'Payment processed successfully.'
        );
    }
}
