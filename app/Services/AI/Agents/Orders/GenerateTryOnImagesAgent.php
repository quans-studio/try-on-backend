<?php

namespace App\Services\AI\Agents\Orders;

use App\DTOs\AI\Images\GeminiImageOptionsDTO;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Prism\Prism\Exceptions\PrismException;
use Prism\Prism\Facades\Prism;
use Prism\Prism\ValueObjects\GeneratedImage;

class GenerateTryOnImagesAgent
{
    private const int MAX_GENERATION_ATTEMPTS = 3;

    /**
     * @param string[] $personImageDataUrls
     * @param string[] $productImageDataUrls
     *
     * @return GeneratedImage
     */
    public function generate(array $personImageDataUrls, array $productImageDataUrls, ?string $productName = null): GeneratedImage
    {
        $prompt = view('prompts.order-try-on.generate-result-images', [
            'productName' => $productName,
        ])->render();

        $options = new GeminiImageOptionsDTO(
            aspectRatio: '1:1',
            imageSize: '1K',
        );

        $providerOptions = array_merge(
            $options->toProviderOptions(),
            [
                'person_images' => $personImageDataUrls,
                'product_images' => $productImageDataUrls,
            ]
        );

        for ($attempt = 1; $attempt <= self::MAX_GENERATION_ATTEMPTS; $attempt++) {
            try {
                $response = Prism::image()
                    ->using('openrouter-image', 'google/gemini-3.1-flash-image-preview')
                    ->withPrompt($prompt)
                    ->withProviderOptions($providerOptions)
                    ->withClientOptions(['timeout' => 180])
                    ->generate();
            } catch (PrismException $e) {
                if ($attempt >= self::MAX_GENERATION_ATTEMPTS) {
                    throw $e;
                }

                Log::warning('OpenRouter try-on image generation failed, will retry.', [
                    'attempt' => $attempt,
                    'max_attempts' => self::MAX_GENERATION_ATTEMPTS,
                    'error' => $e->getMessage(),
                ]);

                Sleep::for(1000 * $attempt)->milliseconds();

                continue;
            }

            if (!$response->hasImages()) {
                throw new \RuntimeException('Try-on generation returned no images.');
            }

            $generatedImage = $response->firstImage();

            if ($generatedImage === null) {
                throw new \RuntimeException('Try-on generation returned no images.');
            }

            return $generatedImage;
        }
    }
}
