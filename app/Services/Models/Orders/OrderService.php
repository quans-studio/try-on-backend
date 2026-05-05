<?php

namespace App\Services\Models\Orders;

use App\Enums\System\MediaCollectionType;
use App\Enums\Orders\OrderStatus;
use App\Models\Orders\Order;
use App\Services\AI\Agents\Orders\GenerateTryOnImagesAgent;
use App\Services\AI\Agents\Orders\ModerateOrderReferenceImagesAgent;
use App\Support\Prism\Media\MediaImageService;
use Illuminate\Support\Facades\Log;
use Spatie\MediaLibrary\MediaCollections\Exceptions\InvalidConversion;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class OrderService
{
    public function __construct(
        protected GenerateTryOnImagesAgent $generateTryOnImagesAgent,
        protected ModerateOrderReferenceImagesAgent $moderateOrderReferenceImagesAgent,
        protected MediaImageService $mediaImageService,
    ) {
    }

    public function generateResultImages(Order $order): void
    {
        if ($order->status !== OrderStatus::New) {
            return;
        }

        try {
            $order->update([
                'status' => OrderStatus::InProgress,
                'started_at' => now(),
                'ended_at' => null,
                'error_message' => null,
            ]);

            $personImageDataUrls = $order->getMedia(MediaCollectionType::PersonReference->value)
                ->map(fn (Media $media) => $this->toDataUrl($media))
                ->filter()
                ->values()
                ->all();

            $productImageDataUrls = $order->getMedia(MediaCollectionType::ProductReference->value)
                ->map(fn (Media $media) => $this->toDataUrl($media))
                ->filter()
                ->values()
                ->all();

            if ($personImageDataUrls === [] || $productImageDataUrls === []) {
                throw new \RuntimeException('Order reference images are missing.');
            }

            $moderation = $this->moderateOrderReferenceImagesAgent->moderate(
                $personImageDataUrls,
                $productImageDataUrls,
            );

            if ($moderation->isUnsafe()) {
                $order->update([
                    'status' => OrderStatus::Error,
                    'error_message' => (string) config('orders.moderation.unsafe_user_message'),
                    'ended_at' => now(),
                ]);

                Log::warning('Order reference images failed moderation.', [
                    'order_id' => $order->id,
                    'reason' => $moderation->unsafeReason,
                ]);

                return;
            }

            if ($moderation->isInternal()) {
                $order->update([
                    'status' => OrderStatus::Error,
                    'error_message' => (string) config('orders.internal_error_message'),
                    'ended_at' => now(),
                ]);

                Log::error('Order reference images moderation request failed.', [
                    'order_id' => $order->id,
                ]);

                return;
            }

            $originalPersonImageDataUrls = $order->getMedia(MediaCollectionType::PersonReference->value)
                ->map(fn (Media $media) => $this->toDataUrl($media, useConversion: false))
                ->filter()
                ->values()
                ->all();

            $originalProductImageDataUrls = $order->getMedia(MediaCollectionType::ProductReference->value)
                ->map(fn (Media $media) => $this->toDataUrl($media, useConversion: false))
                ->filter()
                ->values()
                ->all();

            $optimizedPayloadBytes = $this->calculatePayloadBytes($personImageDataUrls, $productImageDataUrls);
            $originalPayloadBytes = $this->calculatePayloadBytes($originalPersonImageDataUrls, $originalProductImageDataUrls);
            $generationStartedAt = microtime(true);

            $generatedImage = $this->generateTryOnImagesAgent->generate(
                personImageDataUrls: $personImageDataUrls,
                productImageDataUrls: $productImageDataUrls,
                productName: $order->product_name,
            );

            $generationLatencyMs = (int) round((microtime(true) - $generationStartedAt) * 1000);

            $this->mediaImageService->saveGeneratedImage(
                model: $order,
                generatedImage: $generatedImage,
                collectionType: MediaCollectionType::ResultImage,
            );

            $order->update([
                'status' => OrderStatus::Completed,
                'ended_at' => now(),
            ]);

            Log::info('Try-on generation completed.', [
                'order_id' => $order->id,
                'optimized_payload_bytes' => $optimizedPayloadBytes,
                'optimized_payload_kb' => (int) round($optimizedPayloadBytes / 1024),
                'original_payload_bytes' => $originalPayloadBytes,
                'original_payload_kb' => (int) round($originalPayloadBytes / 1024),
                'payload_reduction_percent' => $originalPayloadBytes > 0
                    ? round((1 - ($optimizedPayloadBytes / $originalPayloadBytes)) * 100, 2)
                    : 0,
                'generation_latency_ms' => $generationLatencyMs,
            ]);
        } catch (\Throwable $e) {
            $order->update([
                'status' => OrderStatus::Error,
                'error_message' => (string) config('orders.internal_error_message'),
                'ended_at' => now(),
            ]);

            Log::error('Failed to generate try-on result images.', [
                'order_id' => $order->id,
                'exception' => $e,
            ]);

            throw $e;
        }
    }

    private function toDataUrl(Media $media, bool $useConversion = true): ?string
    {
        if ($useConversion) {
            try {
                $path = $media->getPath(Order::TryOnInputConversion);
            } catch (InvalidConversion) {
                $path = $media->getPath();
            }

            if (!is_file($path)) {
                $path = $media->getPath();
            }
        } else {
            $path = $media->getPath();
        }

        if (!is_file($path)) {
            return null;
        }

        $binary = file_get_contents($path);
        if ($binary === false) {
            return null;
        }

        $mimeType = $media->mime_type ?: 'image/png';

        return sprintf('data:%s;base64,%s', $mimeType, base64_encode($binary));
    }

    /**
     * @param array<int, string> $personImageDataUrls
     * @param array<int, string> $productImageDataUrls
     */
    private function calculatePayloadBytes(array $personImageDataUrls, array $productImageDataUrls): int
    {
        $total = 0;

        foreach ($personImageDataUrls as $value) {
            $total += strlen($value);
        }

        foreach ($productImageDataUrls as $value) {
            $total += strlen($value);
        }

        return $total;
    }
}
