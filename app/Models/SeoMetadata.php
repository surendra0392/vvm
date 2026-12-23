<?php

namespace App\Models;

use App\Enums\RobotsMode;
use App\Enums\SitemapFrequency;
use App\Support\ContentTargets;
use App\Support\SafeDestination;
use Database\Factories\SeoMetadataFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use InvalidArgumentException;

class SeoMetadata extends Model
{
    /** @use HasFactory<SeoMetadataFactory> */
    use HasFactory;

    protected $table = 'seo_metadata';

    protected $fillable = [
        'seoable_type',
        'seoable_id',
        'meta_title',
        'meta_description',
        'canonical_url',
        'og_title',
        'og_description',
        'og_image_media_asset_id',
        'twitter_title',
        'twitter_description',
        'twitter_card_type',
        'twitter_image_media_asset_id',
        'robots_index',
        'robots_follow',
        'robots_mode',
        'include_in_sitemap',
        'structured_data',
        'sitemap_priority',
        'sitemap_change_frequency',
    ];

    public static bool $allowCrossDomainCanonicalOverride = false;

    protected $attributes = [
        'robots_index' => 0,
        'robots_follow' => 0,
        'robots_mode' => 'inherit',
        'include_in_sitemap' => 0,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'seoable_id' => 'integer',
            'og_image_media_asset_id' => 'integer',
            'twitter_image_media_asset_id' => 'integer',
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
            'robots_mode' => RobotsMode::class,
            'include_in_sitemap' => 'boolean',
            'structured_data' => 'array',
            'sitemap_priority' => 'decimal:4',
            'sitemap_change_frequency' => SitemapFrequency::class,
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function ogImageMediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'og_image_media_asset_id');
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function twitterImageMediaAsset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'twitter_image_media_asset_id');
    }

    protected static function booted(): void
    {
        static::saving(function (SeoMetadata $metadata): void {
            ContentTargets::require($metadata->seoable_type, $metadata->seoable_id, ContentTargets::SEO);

            if ($metadata->canonical_url !== null) {
                $valid = self::$allowCrossDomainCanonicalOverride
                    ? SafeDestination::external($metadata->canonical_url)
                    : SafeDestination::canonical($metadata->canonical_url);

                if (! $valid) {
                    throw new InvalidArgumentException('Canonical overrides require an approved HTTPS URL.');
                }
            }
        });
    }

    /** @param Builder<static> $query
     * @return Builder<static>
     */
    public function scopeSitemapEligible(Builder $query): Builder
    {
        return $query->where('include_in_sitemap', true)->where('robots_index', true)
            ->whereHasMorph('seoable', [Page::class, Service::class, Industry::class, PortfolioProject::class, FilmCampaign::class],
                function (Builder $target, string $type): void {
                    $target->published();

                    if ($type === Service::class) {
                        $target->where('destination_type', 'detail');
                    }
                });
    }
}
