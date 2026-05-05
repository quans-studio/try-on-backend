<?php

namespace App\Services\AI\Agents\Orders;

use App\DTOs\AI\Orders\ReferenceImagesModerationOutcome;
use Prism\Prism\Enums\Provider;
use Prism\Prism\Exceptions\PrismException;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Text\Response as TextResponse;
use Prism\Prism\ValueObjects\Media\Image;

class ModerateOrderReferenceImagesAgent
{
    private const PROMPT = <<<'PROMPT'
You are a content moderation system. Multiple images are attached in order: first come person / try-on reference photos, then product / clothing reference photos.

Analyze ALL images together.

Mark as unsafe (safe: false) if ANY image contains:
- nudity or explicit sexual content
- partial nudity or underwear in a sexual context
- violence or gore
- drugs or illegal weapons shown as focus of the image

This is a virtual fitting room service — normal photos of clothing, catalog shots, mannequins, and everyday try-on context are safe.

Reply with a single JSON object only, no markdown fences, no other text:
{"safe": true, "reason": "short explanation"}
or
{"safe": false, "reason": "short explanation"}
PROMPT;

    /**
     * @param  array<int, string>  $personImageDataUrls  data URLs (data:mime;base64,...)
     * @param  array<int, string>  $productImageDataUrls
     */
    public function moderate(array $personImageDataUrls, array $productImageDataUrls): ReferenceImagesModerationOutcome
    {
        $images = [];

        try {
            foreach ($personImageDataUrls as $dataUrl) {
                $images[] = $this->imageFromDataUrl($dataUrl);
            }
            foreach ($productImageDataUrls as $dataUrl) {
                $images[] = $this->imageFromDataUrl($dataUrl);
            }
        } catch (\InvalidArgumentException) {
            return ReferenceImagesModerationOutcome::internal();
        }

        if ($images === []) {
            return ReferenceImagesModerationOutcome::internal();
        }

        $providerOptions = array_merge(
            $this->openRouterReasoningOptions(),
            (array) config('orders.moderation.provider_options', []),
        );

        try {
            $pending = Prism::text()
                ->using(Provider::OpenRouter, (string) config('orders.moderation.model'))
                ->withPrompt(self::PROMPT, $images)
                ->withMaxTokens((int) config('orders.moderation.max_tokens'))
                ->withClientOptions([
                    'timeout' => (int) config('orders.moderation.timeout'),
                ]);

            if ($providerOptions !== []) {
                $pending = $pending->withProviderOptions($providerOptions);
            }

            $response = $pending->asText();
        } catch (PrismException) {
            return ReferenceImagesModerationOutcome::internal();
        }

        $output = $this->extractAssistantOutput($response);

        if (trim($output) === '') {
            return ReferenceImagesModerationOutcome::internal();
        }

        $parsed = $this->parseModerationJson($output);

        if ($parsed === null) {
            return ReferenceImagesModerationOutcome::unsafe('parse_error');
        }

        if (! ($parsed['safe'] ?? false)) {
            return ReferenceImagesModerationOutcome::unsafe((string) ($parsed['reason'] ?? 'unknown'));
        }

        return ReferenceImagesModerationOutcome::ok();
    }

    /**
     * Prism puts the assistant output into {@see TextResponse::$text} from choices.0.message.content.
     * For some Qwen/OpenRouter models with reasoning enabled, the final JSON ends up in reasoning fields while content is empty.
     *
     * @see https://openrouter.ai/docs/guides/best-practices/reasoning-tokens
     */
    private function extractAssistantOutput(TextResponse $response): string
    {
        $text = trim($response->text);
        if ($text !== '') {
            return $text;
        }

        $raw = $response->raw;
        if (! is_array($raw)) {
            return '';
        }

        $message = data_get($raw, 'choices.0.message');
        if (! is_array($message)) {
            return '';
        }

        foreach (['content', 'reasoning', 'reasoning_content', 'reasoning_text'] as $key) {
            $val = $message[$key] ?? null;
            if (is_string($val) && trim($val) !== '') {
                return trim($val);
            }
        }

        $details = $message['reasoning_details'] ?? null;
        if (is_array($details)) {
            $parts = [];
            foreach ($details as $part) {
                if (is_string($part)) {
                    $parts[] = $part;
                } elseif (is_array($part)) {
                    if (isset($part['text']) && is_string($part['text'])) {
                        $parts[] = $part['text'];
                    } elseif (isset($part['content']) && is_string($part['content'])) {
                        $parts[] = $part['content'];
                    }
                }
            }
            $joined = trim(implode("\n", $parts));
            if ($joined !== '') {
                return $joined;
            }
        }

        return '';
    }

    /**
     * @return array{safe: bool, reason?: string}|null
     */
    private function parseModerationJson(string $text): ?array
    {
        if (preg_match('/\{.*\}/s', $text, $matches) !== 1) {
            return null;
        }

        $data = json_decode($matches[0], true);

        if (! is_array($data)) {
            return null;
        }

        return [
            'safe' => (bool) ($data['safe'] ?? false),
            'reason' => isset($data['reason']) ? (string) $data['reason'] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function openRouterReasoningOptions(): array
    {
        $effort = config('orders.moderation.reasoning_effort');

        if (! is_string($effort) || $effort === '') {
            return [];
        }

        return [
            'reasoning' => [
                'effort' => $effort,
            ],
        ];
    }

    private function imageFromDataUrl(string $dataUrl): Image
    {
        if (preg_match('#^data:([^;]+);base64,(.+)$#', $dataUrl, $m) !== 1) {
            throw new \InvalidArgumentException('Invalid data URL.');
        }

        $mime = trim($m[1]);
        $base64 = preg_replace('/\s+/', '', $m[2]) ?? '';

        if ($base64 === '') {
            throw new \InvalidArgumentException('Empty data URL payload.');
        }

        return Image::fromBase64($base64, $mime !== '' ? $mime : null);
    }
}
