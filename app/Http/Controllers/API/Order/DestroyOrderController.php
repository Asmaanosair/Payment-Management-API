<?php

namespace App\Http\Controllers\API\Order;

use App\Exceptions\CannotDeleteOrderWithPaymentsException;
use App\Http\Controllers\Controller;
use App\Service\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DestroyOrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    /**
     * @param int $id
     * @return JsonResponse
     */
    public function __invoke(int $id): JsonResponse
    {
        $order = $this->orderService->findOrder($id);

        if (! $order) {
            return $this->notFound('Order not found.');
        }

        try {
            $this->orderService->deleteOrder($order);
        } catch (CannotDeleteOrderWithPaymentsException $e) {
            return $this->unprocessable($e->getMessage());
        }

        return $this->success(message: 'Order deleted successfully.');
    }
}
