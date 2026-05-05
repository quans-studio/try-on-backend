<?php

namespace App\Http\Controllers\Api\V1\Orders;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Orders\DeleteOrderRequest;
use App\Http\Requests\Api\V1\Orders\IndexOrderRequest;
use App\Http\Requests\Api\V1\Orders\ShowOrderRequest;
use App\Http\Requests\Api\V1\Orders\StoreOrderRequest;
use App\Http\Resources\Api\V1\Orders\IndexOrderResource;
use App\Http\Resources\Api\V1\Orders\ShowOrderResource;
use App\Models\Orders\Order;
use App\DTOs\Orders\CreateOrderDTO;
use App\Services\Api\V1\Orders\OrderService;
use Spatie\QueryBuilder\QueryBuilder;
use Throwable;

/**
 * @tags Try-ons (Orders)
 */
class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
    ) {
    }

    /**
     * List try-ons
     *
     * @response array{
     *   message: string,
     *   data: array{
     *       pagination: array{
     *          page: int,
     *          per_page: int,
     *          total: int,
     *          last_page: int,
     *       },
     *       items: IndexOrderResource[],
     *       items_meta: array{}
     *   }
     * }
     */
    public function index(IndexOrderRequest $request)
    {
        return $this->paginatedSuccess(
            QueryBuilder::for(Order::query(), $request)
                ->allowedFilters(Order::allowedFilters())
                ->allowedSorts(Order::allowedSorts()),
            IndexOrderResource::class,
            $request,
            IndexOrderResource::getItemsMeta(...)
        );
    }

    /**
     * Create a try-on
     *
     * @response array{
     *   message: string,
     *   data: ShowOrderResource
     * }
     *
     * @throws Throwable
     */
    public function store(StoreOrderRequest $request)
    {
        $dto = CreateOrderDTO::fromRequest($request);
        $order = $this->orderService->create($dto);

        return $this->success(new ShowOrderResource($order));
    }

    /**
     * Show a try-on
     *
     * @response array{
     *   message: string,
     *   data: ShowOrderResource
     * }
     */
    public function show(ShowOrderRequest $request, Order $order)
    {
        return $this->success(new ShowOrderResource($order));
    }

    /**
     * Delete a try-on
     *
     * @response array{
     *   message: string,
     *   data: object
     * }
     *
     * @throws Throwable
     */
    public function destroy(DeleteOrderRequest $request, Order $order)
    {
        $this->orderService->delete($order);

        return $this->success(null);
    }
}
