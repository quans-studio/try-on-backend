<?php

namespace App\Models\Orders;

use App\Enums\Orders\OrderStatus;
use App\Enums\System\MediaCollectionType;
use App\Jobs\Orders\GenerateOrderResultImagesJob;
use Eloquent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;

/**
 * @property-read int $id
 * @property OrderStatus $status
 * @property string|null $product_name
 * @property string|null $ip_address
 * @property string|null $error_message
 * @property Carbon|null $started_at
 * @property Carbon|null $ended_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static>|self query()
 *
 * @mixin Eloquent
 */
class Order extends Model implements HasMedia
{
    public const string TryOnInputConversion = 'try-on-input';

    /** Small preview for web lists (grid cards); full-size opens in modal. */
    public const string GridThumbConversion = 'grid-thumb';

    use InteractsWithMedia;

    protected $table = 'orders';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(MediaCollectionType::PersonReference->value)
            ->acceptsMimeTypes(MediaCollectionType::PersonReference->mimeTypes());

        $this->addMediaCollection(MediaCollectionType::ProductReference->value)
            ->acceptsMimeTypes(MediaCollectionType::ProductReference->mimeTypes());

        $this->addMediaCollection(MediaCollectionType::ResultImage->value)
            ->acceptsMimeTypes(MediaCollectionType::ResultImage->mimeTypes());
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $thumbFormat = $this->resolveTryOnInputFormat();

        $this->addMediaConversion(self::GridThumbConversion)
            ->fit(Fit::Max, 320, 320)
            ->format($thumbFormat)
            ->quality(78)
            ->nonQueued()
            ->performOnCollections(
                MediaCollectionType::PersonReference->value,
                MediaCollectionType::ProductReference->value,
                MediaCollectionType::ResultImage->value,
            );

        if (!$this->canGenerateTryOnConversionForMedia($media)) {
            return;
        }

        $maxSide = (int) config('media-library.tryon_input.max_side', 1536);
        $quality = (int) config('media-library.tryon_input.quality', 82);
        $format = $this->resolveTryOnInputFormat();

        $this->addMediaConversion(self::TryOnInputConversion)
            ->fit(Fit::Max, $maxSide, $maxSide)
            ->format($format)
            ->quality($quality)
            ->nonQueued()
            ->performOnCollections(
                MediaCollectionType::PersonReference->value,
                MediaCollectionType::ProductReference->value,
            );
    }

    /**
     * URL for grid thumbnails: smallest available derived image, then original.
     */
    public static function mediaGridPreviewUrl(Media $media): string
    {
        if ($media->hasGeneratedConversion(self::GridThumbConversion)) {
            return $media->getUrl(self::GridThumbConversion);
        }

        if ($media->hasGeneratedConversion(self::TryOnInputConversion)) {
            return $media->getUrl(self::TryOnInputConversion);
        }

        return $media->getUrl();
    }

    private function resolveTryOnInputFormat(): string
    {
        $configuredFormat = strtolower((string) config('media-library.tryon_input.format', 'webp'));
        if ($configuredFormat !== 'webp') {
            return $configuredFormat;
        }

        if (function_exists('gd_info')) {
            $gdInfo = gd_info();
            if (($gdInfo['WebP Support'] ?? false) === true) {
                return 'webp';
            }
        }

        return 'jpg';
    }

    private function canGenerateTryOnConversionForMedia(?Media $media): bool
    {
        if ($media === null) {
            return true;
        }

        if ($media->mime_type !== 'image/webp') {
            return true;
        }

        if (!function_exists('gd_info')) {
            return true;
        }

        $gdInfo = gd_info();

        return ($gdInfo['WebP Support'] ?? false) === true;
    }

    /**
     * @return array<int, AllowedFilter>
     */
    public static function allowedFilters(): array
    {
        return [
            AllowedFilter::exact('status'),
        ];
    }

    /**
     * @return array<int, AllowedSort>
     */
    public static function allowedSorts(): array
    {
        return [
            AllowedSort::field('id'),
            AllowedSort::field('created_at'),
            AllowedSort::field('status'),
        ];
    }
}
