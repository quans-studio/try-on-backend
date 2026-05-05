<?php

declare(strict_types=1);

namespace App\Support\Prism\Providers\OpenRouterImage\Maps;

use Illuminate\Support\Arr;
use Prism\Prism\Images\Request;

class ImageRequestMap
{
    /**
     * Map Prism Image Request to OpenRouter chat/completions format
     *
     * @return array<string, mixed>
     */
    public static function map(Request $request): array
    {
        $providerOptions = $request->providerOptions();
        $content = self::buildContent($request->prompt(), $providerOptions);

        // OpenRouter uses chat/completions endpoint with modalities
        $baseData = [
            'model' => $request->model(),
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $content,
                ],
            ],
            'modalities' => ['image', 'text'],
            'stream' => false,
        ];

        // Handle Gemini-specific image configuration
        $imageConfig = [];

        if (isset($providerOptions['aspect_ratio'])) {
            $imageConfig['aspect_ratio'] = $providerOptions['aspect_ratio'];
        }

        if (isset($providerOptions['image_size'])) {
            $imageConfig['image_size'] = $providerOptions['image_size'];
        }

        // If there's a pre-built image_config, use it
        if (isset($providerOptions['image_config'])) {
            $imageConfig = array_merge($imageConfig, $providerOptions['image_config']);
        }

        if (!empty($imageConfig)) {
            $baseData['image_config'] = $imageConfig;
        }

        // Add any additional options not explicitly handled
        $knownOptions = ['aspect_ratio', 'image_size', 'image_config', 'person_images', 'product_images'];
        $additionalOptions = array_diff_key($providerOptions, array_flip($knownOptions));

        return array_merge(
            $baseData,
            Arr::whereNotNull($additionalOptions)
        );
    }

    /**
     * Build OpenRouter multimodal message content.
     *
     * @param array<string, mixed> $providerOptions
     * @return string|array<int, array<string, mixed>>
     */
    protected static function buildContent(string $prompt, array $providerOptions): string|array
    {
        /** @var array<int, string> $personImages */
        $personImages = array_values(array_filter(
            $providerOptions['person_images'] ?? [],
            static fn (mixed $value): bool => is_string($value) && $value !== ''
        ));

        /** @var array<int, string> $productImages */
        $productImages = array_values(array_filter(
            $providerOptions['product_images'] ?? [],
            static fn (mixed $value): bool => is_string($value) && $value !== ''
        ));

        if ($personImages === [] && $productImages === []) {
            return $prompt;
        }

        $content = [
            [
                'type' => 'text',
                'text' => $prompt,
            ],
        ];

        if ($personImages !== []) {
            $content[] = [
                'type' => 'text',
                'text' => 'Person reference images:',
            ];

            foreach ($personImages as $url) {
                $content[] = [
                    'type' => 'image_url',
                    'image_url' => ['url' => $url],
                ];
            }
        }

        if ($productImages !== []) {
            $content[] = [
                'type' => 'text',
                'text' => 'Product reference images:',
            ];

            foreach ($productImages as $url) {
                $content[] = [
                    'type' => 'image_url',
                    'image_url' => ['url' => $url],
                ];
            }
        }

        return $content;
    }
}
