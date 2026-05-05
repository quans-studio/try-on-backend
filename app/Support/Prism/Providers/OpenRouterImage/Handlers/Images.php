<?php

declare(strict_types=1);

namespace App\Support\Prism\Providers\OpenRouterImage\Handlers;

use App\Support\Prism\Providers\OpenRouterImage\Concerns\ValidatesResponse;
use App\Support\Prism\Providers\OpenRouterImage\Maps\ImageRequestMap;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response as ClientResponse;
use Prism\Prism\Images\Request;
use Prism\Prism\Images\Response;
use Prism\Prism\Images\ResponseBuilder;
use Prism\Prism\ValueObjects\GeneratedImage;
use Prism\Prism\ValueObjects\Meta;
use Prism\Prism\ValueObjects\Usage;

class Images
{
    use ValidatesResponse;

    public function __construct(protected PendingRequest $client)
    {
    }

    public function handle(Request $request): Response
    {
        $response = $this->sendRequest($request);
        $this->validateResponse($response);

        $data = $response->json();

        $images = $this->extractImages($data);

        $responseBuilder = new ResponseBuilder(
            usage: new Usage(
                promptTokens: data_get($data, 'usage.prompt_tokens', 0),
                completionTokens: data_get($data, 'usage.completion_tokens', 0),
            ),
            meta: new Meta(
                id: data_get($data, 'id', 'img_' . bin2hex(random_bytes(8))),
                model: data_get($data, 'model', $request->model()),
                rateLimits: [],
            ),
            images: $images,
        );

        return $responseBuilder->toResponse();
    }

    protected function sendRequest(Request $request): ClientResponse
    {
        return $this->client->post('chat/completions', ImageRequestMap::map($request));
    }

    /**
     * Extract images from OpenRouter response format
     *
     * @param array<string, mixed> $data
     *
     * @return GeneratedImage[]
     */
    protected function extractImages(array $data): array
    {
        $images = [];

        // OpenRouter returns images in choices[0].message.images[]
        $choices = data_get($data, 'choices', []);

        foreach ($choices as $choice) {
            $message = data_get($choice, 'message', []);
            $messageImages = data_get($message, 'images', []);
            $revisedPrompt = data_get($message, 'content');

            foreach ($messageImages as $imageData) {
                $imageUrl = data_get($imageData, 'image_url.url');

                if (!$imageUrl) {
                    continue;
                }

                // Parse base64 data URL if present
                $url = null;
                $base64 = null;
                $mimeType = null;

                if (str_starts_with($imageUrl, 'data:')) {
                    // Extract base64 and MIME type from data URL
                    // Format: data:image/png;base64,<base64_data>
                    $parts = explode(',', $imageUrl, 2);
                    if (count($parts) === 2) {
                        $base64 = $parts[1];

                        // Extract MIME type from data URL header
                        $header = $parts[0];
                        if (preg_match('/data:([^;]+)/', $header, $matches)) {
                            $mimeType = trim($matches[1]);
                        }
                    }
                } else {
                    $url = $imageUrl;
                }

                $images[] = new GeneratedImage(
                    url: $url,
                    base64: $base64,
                    revisedPrompt: $revisedPrompt,
                    mimeType: $mimeType,
                );
            }
        }

        return $images;
    }
}
