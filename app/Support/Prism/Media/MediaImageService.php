<?php

namespace App\Support\Prism\Media;

use App\Enums\System\MediaCollectionType;
use Illuminate\Support\Str;
use Prism\Prism\ValueObjects\GeneratedImage;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileDoesNotExist;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileIsTooBig;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaImageService
{
    /**
     * Save generated image to media library
     *
     * @param HasMedia $model Model that implements HasMedia interface
     * @param GeneratedImage $generatedImage Generated image from AI
     * @param MediaCollectionType $collectionType Media collection type
     *
     * @throws FileCannotBeAdded
     * @throws FileDoesNotExist
     * @throws FileIsTooBig
     * @throws \Exception
     */
    public function saveGeneratedImage(
        HasMedia $model,
        GeneratedImage $generatedImage,
        MediaCollectionType $collectionType,
    ): Media {
        if (!$generatedImage->hasUrl() && !$generatedImage->hasBase64()) {
            throw new \Exception('Generated image does not contain URL or base64 data');
        }

        if ($generatedImage->hasBase64()) {
            return $this->saveFromBase64(
                model: $model,
                generatedImage: $generatedImage,
                collectionType: $collectionType,
            );
        }

        return $this->saveFromUrl(
            model: $model,
            generatedImage: $generatedImage,
            collectionType: $collectionType,
        );
    }

    /**
     * Save image from base64 data
     */
    protected function saveFromBase64(
        HasMedia $model,
        GeneratedImage $generatedImage,
        MediaCollectionType $collectionType,
    ): Media {
        $base64 = $generatedImage->base64();
        if ($base64 === null) {
            throw new \Exception('Generated image base64 data is null');
        }

        $imageContent = base64_decode($base64);
        $mimeType = $generatedImage->mimeType() ?? 'image/png';
        $extension = $this->getExtensionFromMimeType($mimeType);

        $finalFileName = Str::random(16) . '.' . $extension;

        /** @var HasMedia&\Spatie\MediaLibrary\InteractsWithMedia $model */
        /** @var \Spatie\MediaLibrary\MediaCollections\FileAdder $mediaAdder */
        $mediaAdder = $model
            ->addMediaFromString($imageContent)
            ->usingFileName($finalFileName);

        return $mediaAdder->toMediaCollection($collectionType->value);
    }

    /**
     * Save image from URL
     */
    protected function saveFromUrl(
        HasMedia $model,
        GeneratedImage $generatedImage,
        MediaCollectionType $collectionType,
    ): Media {
        /** @var HasMedia&\Spatie\MediaLibrary\InteractsWithMedia $model */
        /** @var \Spatie\MediaLibrary\MediaCollections\FileAdder $mediaAdder */
        $mediaAdder = $model->addMediaFromUrl(
            $generatedImage->url,
            $collectionType->mimeTypes()
        );

        return $mediaAdder->toMediaCollection($collectionType->value);
    }

    /**
     * Get file extension from MIME type
     */
    protected function getExtensionFromMimeType(string $mimeType): string
    {
        return match ($mimeType) {
            'image/png' => 'png',
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'png',
        };
    }
}
