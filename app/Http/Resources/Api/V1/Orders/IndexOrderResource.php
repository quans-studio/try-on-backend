<?php

namespace App\Http\Resources\Api\V1\Orders;

use App\Enums\System\MediaCollectionType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Orders\Order
 */
class IndexOrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $personCollection = MediaCollectionType::PersonReference->value;
        $productCollection = MediaCollectionType::ProductReference->value;
        $resultCollection = MediaCollectionType::ResultImage->value;

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'product_name' => $this->product_name,
            'error_message' => $this->error_message,
            'started_at' => $this->started_at?->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            /** @var array<int, string> */
            'person_reference' => $this->getMedia($personCollection)->map(fn ($media) => $media->getUrl())->values()->all(),
            /** @var array<int, string> */
            'product_reference' => $this->getMedia($productCollection)->map(fn ($media) => $media->getUrl())->values()->all(),
            /** @var array<int, string> */
            'result_images' => $this->getMedia($resultCollection)->map(fn ($media) => $media->getUrl())->values()->all(),
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, \App\Models\Orders\Order>  $items
     * @return array<string, mixed>
     */
    public static function getItemsMeta($items): array
    {
        return [];
    }
}
