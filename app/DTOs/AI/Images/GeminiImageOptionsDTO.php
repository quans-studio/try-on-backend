<?php

namespace App\DTOs\AI\Images;

use App\DTOs\BaseDTO;

/**
 * Provider options for Google Gemini image generation via OpenRouter.
 *
 * Supported parameters:
 * - aspect_ratio: 1:1, 2:3, 3:2, 3:4, 4:3, 4:5, 5:4, 9:16, 16:9, 21:9
 * - image_size: 1K, 2K, 4K
 */
final readonly class GeminiImageOptionsDTO extends BaseDTO
{
    public function __construct(
        public ?string $aspectRatio = null,
        public ?string $imageSize = null,
    ) {
        $this->validate();
    }

    /**
     * @return array<string, mixed>
     */
    public function toProviderOptions(): array
    {
        $options = [];

        if ($this->aspectRatio !== null) {
            $options['aspect_ratio'] = $this->aspectRatio;
        }

        if ($this->imageSize !== null) {
            $options['image_size'] = $this->imageSize;
        }

        return $options;
    }

    private function validate(): void
    {
        $allowedAspectRatios = ['1:1', '2:3', '3:2', '3:4', '4:3', '4:5', '5:4', '9:16', '16:9', '21:9'];
        $allowedImageSizes = ['1K', '2K', '4K'];

        if ($this->aspectRatio !== null && !in_array($this->aspectRatio, $allowedAspectRatios, true)) {
            throw new \InvalidArgumentException('Invalid Gemini image option "aspect_ratio": ' . $this->aspectRatio);
        }

        if ($this->imageSize !== null && !in_array($this->imageSize, $allowedImageSizes, true)) {
            throw new \InvalidArgumentException('Invalid Gemini image option "image_size": ' . $this->imageSize);
        }
    }
}
