<?php

namespace App\Http\Controllers\API\Order;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Service\OrderService;
use Illuminate\Http\JsonResponse;

class StoreOrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    /**
     * @param StoreOrderRequest $request
     * @return JsonResponse
     */
    public function __invoke(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->createOrder(
            auth()->id(),
            $request->validated('items')
        );

        return $this->created(
            new OrderResource($order),
            'Order created successfully.'
        );
    }
}
