<?php

namespace App\Http\Controllers\API\Order;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Service\OrderService;
use Illuminate\Http\JsonResponse;

class UpdateOrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    /**
     * @param UpdateOrderRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function __invoke(UpdateOrderRequest $request, int $id): JsonResponse
    {
        $order = $this->orderService->findOrder($id);

        if (! $order) {
            return $this->notFound('Order not found.');
        }

        return $this->success(
            new OrderResource($this->orderService->updateOrder($order, $request->validated())),
            'Order updated successfully.'
        );
    }
}
