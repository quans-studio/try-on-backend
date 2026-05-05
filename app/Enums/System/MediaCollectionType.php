<?php

namespace App\Enums\System;

enum MediaCollectionType: string
{
    case PersonReference = 'person-reference';
    case ProductReference = 'product-reference';
    case ResultImage = 'result-image';

    /**
     * @return array<int, string>
     */
    public function mimeTypes(): array
    {
        return match ($this) {
            self::PersonReference,
            self::ProductReference,
            self::ResultImage => [
                'image/png',
                'image/jpeg',
                'image/webp',
            ],
        };
    }
}
