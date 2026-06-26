<?php

namespace App\Http\Controllers\API\Payment;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Service\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IndexPaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService) {}

    public function __invoke(Request $request): JsonResponse
    {
        $payments = $this->paymentService->getAllPayments(
            (int) $request->query('per_page', 15)
        );

        return $this->paginated(
            PaymentResource::collection($payments->items()),
            $payments,
            'Payments retrieved successfully.'
        );
    }
}
