<?php

namespace App\Services\Api\V1\Orders;

use App\DTOs\Orders\CreateOrderDTO;
use App\Enums\Orders\OrderStatus;
use App\Enums\System\MediaCollectionType;
use App\Models\Orders\Order;
use App\Jobs\Orders\GenerateOrderResultImagesJob;

class OrderService
{
    public function create(CreateOrderDTO $dto): Order
    {
        $order = Order::create([
            'status' => OrderStatus::New,
            'product_name' => $dto->productName,
            'ip_address' => $dto->ipAddress,
        ]);

        foreach ($dto->personImages as $file) {
            $order->addMedia($file)->toMediaCollection(MediaCollectionType::PersonReference->value);
        }

        foreach ($dto->productImages as $file) {
            $order->addMedia($file)->toMediaCollection(MediaCollectionType::ProductReference->value);
        }

        GenerateOrderResultImagesJob::dispatch($order->id);

        return $order;
    }

    public function delete(Order $order): Order
    {
        $order->delete();

        return $order;
    }
}
