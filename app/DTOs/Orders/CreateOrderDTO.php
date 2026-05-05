<?php

namespace App\DTOs\Orders;

use App\Http\Requests\Api\V1\Orders\StoreOrderRequest;
use Illuminate\Http\UploadedFile;

class CreateOrderDTO
{
    /**
     * @param array<int, UploadedFile> $personImages
     * @param array<int, UploadedFile> $productImages
     */
    public function __construct(
        public readonly array $personImages,
        public readonly array $productImages,
        public readonly ?string $productName = null,
        public readonly ?string $ipAddress = null,
    ) {
    }

    public static function fromRequest(StoreOrderRequest $request): self
    {
        $personImages = $request->file('person_images') ?? [];
        $productImages = $request->file('product_images') ?? [];

        return new self(
            personImages: is_array($personImages) ? $personImages : [$personImages],
            productImages: is_array($productImages) ? $productImages : [$productImages],
            productName: $request->string('product_name')->trim()->toString() ?: null,
            ipAddress: $request->ip(),
        );
    }
}
