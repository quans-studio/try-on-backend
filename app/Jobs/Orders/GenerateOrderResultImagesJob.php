<?php

namespace App\Jobs\Orders;

use App\Enums\System\QueueType;
use App\Models\Orders\Order;
use App\Services\Models\Orders\OrderService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

class GenerateOrderResultImagesJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(
        public readonly int $orderId,
    ) {
        $this->onQueue(QueueType::OrderResultImagesGeneration->value);
    }

    public function handle(OrderService $orderService): void
    {
        $order = Order::query()->find($this->orderId);
        if ($order === null) {
            return;
        }

        $orderService->generateResultImages($order);
    }
}
