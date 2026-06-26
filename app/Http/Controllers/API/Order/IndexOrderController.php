<?php

namespace App\Http\Controllers\API\Order;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Service\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IndexOrderController extends Controller
{
    public function __construct(private readonly OrderService $orderService) {}

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function __invoke(Request $request): JsonResponse
    {
        $orders = $this->orderService->listOrders(
            $request->query('status'),
            (int) $request->query('per_page', 15)
        );

        return $this->paginated(
            OrderResource::collection($orders->items()),
            $orders
        );
    }
}
