<?php

namespace App\Models;

use App\Enums\AssetSource;
use App\Enums\AssetStatus;
use App\Enums\Visibility;
use Database\Factories\MediaAssetFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MediaAsset extends Model implements HasMedia
{
    /** @use HasFactory<MediaAssetFactory> */
    use HasFactory;

    use InteractsWithMedia;
    use SoftDeletes { forceDelete as private purgeRegistryEntry; }

    protected $fillable = [
        'asset_key',
        'title',
        'original_filename',
        'description',
        'alt_text',
        'caption',
        'credit',
        'copyright_information',
        'source_type',
        'asset_category',
        'asset_status',
        'mime_type',
        'width',
        'height',
        'file_size',
        'checksum',
        'focal_point_x',
        'focal_point_y',
        'visibility',
        'uploaded_by_admin_id',
        'media_folder_id',
        'conversion_status',
        'conversion_error',
        'is_canonical',
        'canonical_slot',
        'is_alternative_candidate',
    ];

    protected $hidden = ['checksum', 'uploaded_by_admin_id'];

    protected $attributes = [
        'source_type' => 'other',
        'asset_status' => 'pending_import',
        'visibility' => 'private',
        'conversion_status' => 'pending',
        'is_canonical' => 0,
        'is_alternative_candidate' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'source_type' => AssetSource::class,
            'asset_status' => AssetStatus::class,
            'width' => 'integer',
            'height' => 'integer',
            'file_size' => 'integer',
            'focal_point_x' => 'decimal:4',
            'focal_point_y' => 'decimal:4',
            'visibility' => Visibility::class,
            'uploaded_by_admin_id' => 'integer',
            'media_folder_id' => 'integer',
            'is_canonical' => 'boolean',
            'is_alternative_candidate' => 'boolean',
        ];
    }

    /** @return HasMany<MediaAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(MediaAssignment::class, 'media_asset_id')->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<SeoMetadata, $this> */
    public function openGraphMetadata(): HasMany
    {
        return $this->hasMany(SeoMetadata::class, 'og_image_media_asset_id');
    }

    /** @return HasMany<SeoMetadata, $this> */
    public function twitterMetadata(): HasMany
    {
        return $this->hasMany(SeoMetadata::class, 'twitter_image_media_asset_id');
    }

    /** @return HasMany<EnquiryProposal, $this> */
    public function proposals(): HasMany
    {
        return $this->hasMany(EnquiryProposal::class, 'media_asset_id');
    }

    /** @return BelongsTo<Admin, $this> */
    public function uploadedByAdmin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'uploaded_by_admin_id');
    }

    /** @return BelongsTo<MediaFolder, $this> */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'media_folder_id');
    }

    public function registerMediaCollections(): void
    {
        $privateDisk = (string) config('site.private_media_disk', 'local');
        $publicDisk = (string) config('site.public_media_disk', 'public');

        $this->addMediaCollection('original')->useDisk($privateDisk)->singleFile();
        $this->addMediaCollection('public_delivery')->useDisk($publicDisk)->singleFile();
    }

    public static bool $skipOriginalConversions = false;

    public function registerMediaConversions(?Media $media = null): void
    {
        if ($media !== null && ! str_starts_with((string) $media->mime_type, 'image/')) {
            return;
        }

        if (self::$skipOriginalConversions) {
            return;
        }

        $this->addMediaConversion('thumb')
            ->performOnCollections('original', 'public_delivery')
            ->nonQueued()
            ->fit(Fit::Max, 360, 360)
            ->format('webp')
            ->quality(82);

        $this->addMediaConversion('card')
            ->performOnCollections('original', 'public_delivery')
            ->nonQueued()
            ->fit(Fit::Max, 960, 960)
            ->format('webp')
            ->quality(85);

        $this->addMediaConversion('hero')
            ->performOnCollections('original', 'public_delivery')
            ->nonQueued()
            ->fit(Fit::Max, 1600, 1600)
            ->format('webp')
            ->quality(86);
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('asset_status', AssetStatus::Active)->where('visibility', Visibility::Public);
    }

    public function isPubliclyDeliverable(): bool
    {
        return ! $this->trashed()
            && $this->asset_status === AssetStatus::Active
            && $this->visibility === Visibility::Public;
    }

    public function publicUrl(?string $conversion = null): ?string
    {
        if (! $this->isPubliclyDeliverable()) {
            return null;
        }

        $publicDisk = (string) config('site.public_media_disk', 'public');

        $delivery = $this->getFirstMedia('public_delivery');
        if ($delivery !== null && $delivery->disk === $publicDisk) {
            return $this->resolvePublicMediaUrl($delivery, $publicDisk, $conversion);
        }

        $media = $this->getFirstMedia('original');
        if ($media === null || $media->disk !== $publicDisk) {
            return null;
        }

        return $this->resolvePublicMediaUrl($media, $publicDisk, $conversion);
    }

    private function resolvePublicMediaUrl(Media $media, string $disk, ?string $conversion): ?string
    {
        $isLocalDriver = config("filesystems.disks.{$disk}.driver") === 'local';

        if ($conversion !== null && $media->hasGeneratedConversion($conversion)) {
            if (! $isLocalDriver || Storage::disk($disk)->exists($media->getPathRelativeToRoot($conversion))) {
                return $media->getUrl($conversion);
            }
        }

        if ($isLocalDriver && ! Storage::disk($disk)->exists($media->getPathRelativeToRoot())) {
            return null;
        }

        return $media->getUrl();
    }

    /** @return array<string, string> */
    public function publicVariants(): array
    {
        if (! $this->isPubliclyDeliverable()) {
            return [];
        }

        $variants = [];
        foreach (['thumb', 'card', 'hero'] as $conversion) {
            $url = $this->publicUrl($conversion);
            if ($url !== null) {
                $variants[$conversion] = $url;
            }
        }

        return $variants;
    }

    public function forceDelete(): ?bool
    {
        return $this->getConnection()->transaction(function (): ?bool {
            static::withTrashed()->lockForUpdate()->findOrFail($this->getKey());

            if ($this->assignments()->exists() || $this->openGraphMetadata()->exists()
                || $this->twitterMetadata()->exists() || $this->settings()->exists()
                || $this->proposals()->exists() || $this->media()->exists()) {
                throw new LogicException('Detach this asset and remove its managed files before purging it.');
            }

            return $this->purgeRegistryEntry();
        });
    }

    /** @return HasMany<Setting, $this> */
    public function settings(): HasMany
    {
        return $this->hasMany(Setting::class);
    }
}
