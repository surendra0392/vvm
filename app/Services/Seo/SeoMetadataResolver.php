<?php

namespace App\Services\Seo;

use App\Enums\AssetStatus;
use App\Enums\RobotsMode;
use App\Enums\SettingGroup;
use App\Enums\Visibility;
use App\Models\MediaAsset;
use App\Models\SeoMetadata;
use App\Services\Settings\SettingsService;
use Illuminate\Support\Str;

/**
 * Authoritative precedence-based metadata resolver used across all public Inertia responses
 * and SEO administration diagnostics/previews.
 *
 * Precedence:
 * 1. Approved explicit metadata on the exact published content revision (or explicit live record for catalog/admin preview)
 * 2. Approved content-specific title & description
 * 3. Controlled content-type title template with allowlisted placeholders (no duplicate brand suffix)
 * 4. Approved global SEO website defaults
 * 5. Safe application-level fallback
 */
final class SeoMetadataResolver
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly CanonicalUrlResolver $canonical,
    ) {}

    /**
     * @param  array<string, mixed>|null  $seoSnap
     * @param  array<string, string>  $templateContext
     * @return array{
     *   title: string,
     *   description: string,
     *   canonical: string,
     *   og_title: string,
     *   og_description: string,
     *   og_type: string,
     *   og_locale: string,
     *   og_image: ?array<string, mixed>,
     *   twitter_card: string,
     *   twitter_title: string,
     *   twitter_description: string,
     *   twitter_image: ?array<string, mixed>,
     *   twitter_site: ?string,
     *   robots_index: bool,
     *   robots_follow: bool,
     *   verification: array{google: ?string, bing: ?string},
     *   sources: array{title: string, description: string, social_image: string, canonical: string, indexing: string}
     * }
     */
    public function resolve(
        ?array $seoSnap,
        ?SeoMetadata $liveSeo,
        string $contentTitle,
        ?string $contentDescription,
        string $path,
        string $templateKey = 'page',
        array $templateContext = [],
        bool $forceNoindex = false,
        ?int $paginationPage = null,
    ): array {
        $seoSettings = $this->settings->group(SettingGroup::Seo->value);
        $brandingSettings = $this->settings->group(SettingGroup::Branding->value);

        $brandName = $this->clean($seoSettings['brand_name'] ?? null) ?? config()->string('app.name', 'Visual Vibe Media');
        $defaultGlobalTitle = $this->clean($seoSettings['default_title'] ?? null)
            ?? ($brandName.' | Digital Marketing, Creative Media & Film Promotions');
        $defaultGlobalDesc = $this->clean($seoSettings['default_description'] ?? null)
            ?? 'Visual Vibe Media brings digital marketing, creative branding, media production and film promotions together to help brands connect with their audiences.';

        $templates = is_array($seoSettings['title_templates'] ?? null) ? $seoSettings['title_templates'] : [];
        $socialDefaults = is_array($seoSettings['default_social_metadata'] ?? null) ? $seoSettings['default_social_metadata'] : [];

        $explicitMetaTitle = $this->clean($seoSnap['meta_title'] ?? $liveSeo?->meta_title);
        $explicitMetaDesc = $this->clean($seoSnap['meta_description'] ?? $liveSeo?->meta_description);
        $explicitCanonical = $this->clean($seoSnap['canonical_url'] ?? $liveSeo?->canonical_url);
        $explicitOgTitle = $this->clean($seoSnap['og_title'] ?? $liveSeo?->og_title);
        $explicitOgDesc = $this->clean($seoSnap['og_description'] ?? $liveSeo?->og_description);
        $explicitTwitterTitle = $this->clean($seoSnap['twitter_title'] ?? $liveSeo?->twitter_title);
        $explicitTwitterDesc = $this->clean($seoSnap['twitter_description'] ?? $liveSeo?->twitter_description);
        $explicitCardType = $this->clean($seoSnap['twitter_card_type'] ?? $liveSeo?->twitter_card_type);

        // 1. Meta title resolution
        $cleanContentTitle = $this->clean($contentTitle);
        if ($explicitMetaTitle !== null) {
            $title = $explicitMetaTitle;
            $titleSource = 'explicit_metadata';
        } elseif ($cleanContentTitle !== null && $path !== '/') {
            $template = is_string($templates[$templateKey] ?? null) ? $templates[$templateKey] : null;
            if ($template !== null) {
                $title = $this->applyTemplate($template, array_merge([
                    'page_title' => $cleanContentTitle,
                    'service_name' => $cleanContentTitle,
                    'industry_name' => $cleanContentTitle,
                    'project_title' => $cleanContentTitle,
                    'brand_name' => $brandName,
                ], $templateContext), $brandName);
                $titleSource = 'title_template';
            } else {
                $title = Str::contains(Str::lower($cleanContentTitle), Str::lower($brandName))
                    ? $cleanContentTitle
                    : $cleanContentTitle.' | '.$brandName;
                $titleSource = 'content_title';
            }
        } elseif ($defaultGlobalTitle !== '') {
            $title = $defaultGlobalTitle;
            $titleSource = 'global_default';
        } else {
            $title = $brandName;
            $titleSource = 'app_fallback';
        }

        // 2. Meta description resolution
        $cleanContentDesc = $this->clean($contentDescription);
        if ($explicitMetaDesc !== null) {
            $description = $explicitMetaDesc;
            $descSource = 'explicit_metadata';
        } elseif ($cleanContentDesc !== null) {
            $description = $cleanContentDesc;
            $descSource = 'content_summary';
        } elseif ($defaultGlobalDesc !== '') {
            $description = $defaultGlobalDesc;
            $descSource = 'global_default';
        } else {
            $description = '';
            $descSource = 'app_fallback';
        }

        // 3. Canonical URL resolution
        if ($explicitCanonical !== null && $paginationPage === null) {
            $canonical = $explicitCanonical;
            $canonicalSource = 'explicit_override';
        } else {
            $canonical = $this->canonical->forPath($path, $paginationPage);
            $canonicalSource = $paginationPage !== null && $paginationPage >= 2 ? 'paginated_canonical' : 'route_canonical';
        }

        // 4. Social images (strictly public ready media only; fallback to branding.default_social_image)
        $ogAssetId = ! empty($seoSnap['og_image_media_asset_id'])
            ? (int) $seoSnap['og_image_media_asset_id']
            : $liveSeo?->og_image_media_asset_id;
        $twitterAssetId = ! empty($seoSnap['twitter_image_media_asset_id'])
            ? (int) $seoSnap['twitter_image_media_asset_id']
            : $liveSeo?->twitter_image_media_asset_id;

        $ogImage = $this->resolvePublicShareImage($ogAssetId, $title);
        $imageSource = $ogImage !== null ? 'explicit_social_image' : 'none';

        if ($ogImage === null) {
            $globalSocialId = $this->settings->get(SettingGroup::Branding->value, 'default_social_image');
            if (is_numeric($globalSocialId) && (int) $globalSocialId > 0) {
                $ogImage = $this->resolvePublicShareImage((int) $globalSocialId, $title);
                if ($ogImage !== null) {
                    $imageSource = 'global_default_social_image';
                }
            }
        }

        $twitterImage = $twitterAssetId !== null
            ? ($this->resolvePublicShareImage($twitterAssetId, $title) ?? $ogImage)
            : $ogImage;

        // 5. Indexing policy (defense-in-depth across environment, global gate, and record mode)
        $robotsModeRaw = $seoSnap['robots_mode'] ?? ($liveSeo?->robots_mode instanceof RobotsMode ? $liveSeo->robots_mode->value : $liveSeo?->robots_mode);
        $robotsMode = RobotsMode::tryFrom((string) $robotsModeRaw) ?? RobotsMode::Inherit;
        $recordAllowsIndex = (bool) ($seoSnap['robots_index'] ?? ($liveSeo !== null ? $liveSeo->robots_index : false));
        $recordAllowsFollow = (bool) ($seoSnap['robots_follow'] ?? ($liveSeo !== null ? $liveSeo->robots_follow : false));

        $globalIndexingEnabled = (bool) ($seoSettings['allow_indexing'] ?? false);
        $isProduction = app()->isProduction();

        if ($forceNoindex) {
            $robotsIndex = false;
            $indexingSource = 'route_policy_noindex';
        } elseif (! $isProduction) {
            $robotsIndex = false;
            $indexingSource = 'non_production_environment';
        } elseif (! $globalIndexingEnabled) {
            $robotsIndex = false;
            $indexingSource = 'global_release_gate_disabled';
        } elseif ($robotsMode === RobotsMode::Noindex || ! $recordAllowsIndex) {
            $robotsIndex = false;
            $indexingSource = 'record_noindex';
        } else {
            $robotsIndex = true;
            $indexingSource = 'eligible_production_index';
        }

        $robotsFollow = ! $forceNoindex && $isProduction && $globalIndexingEnabled && ($robotsIndex || $recordAllowsFollow);

        $ogTitle = $explicitOgTitle ?? $explicitMetaTitle ?? $this->clean($socialDefaults['default_share_title'] ?? null) ?? $title;
        $ogDesc = $explicitOgDesc ?? $explicitMetaDesc ?? $this->clean($socialDefaults['default_share_description'] ?? null) ?? $description;
        $twitterTitle = $explicitTwitterTitle ?? $ogTitle;
        $twitterDesc = $explicitTwitterDesc ?? $ogDesc;
        $cardType = $explicitCardType ?? (is_string($socialDefaults['twitter_card_type'] ?? null) ? $socialDefaults['twitter_card_type'] : null) ?? ($ogImage !== null ? 'summary_large_image' : 'summary');

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'og_title' => $ogTitle,
            'og_description' => $ogDesc,
            'og_type' => 'website',
            'og_locale' => is_string($socialDefaults['og_locale'] ?? null) ? $socialDefaults['og_locale'] : 'en_IN',
            'og_image' => $ogImage,
            'twitter_card' => $twitterImage !== null ? $cardType : 'summary',
            'twitter_title' => $twitterTitle,
            'twitter_description' => $twitterDesc,
            'twitter_image' => $twitterImage,
            'twitter_site' => $this->clean($socialDefaults['twitter_site'] ?? null),
            'robots_index' => $robotsIndex,
            'robots_follow' => $robotsFollow,
            'verification' => [
                'google' => $this->clean($seoSettings['google_site_verification'] ?? null),
                'bing' => $this->clean($seoSettings['bing_site_verification'] ?? null),
            ],
            'sources' => [
                'title' => $titleSource,
                'description' => $descSource,
                'social_image' => $imageSource,
                'canonical' => $canonicalSource,
                'indexing' => $indexingSource,
            ],
        ];
    }

    /** @param array<string, string> $context */
    public function applyTemplate(string $template, array $context, string $brandName): string
    {
        $titleToken = $context['page_title'] ?? $context['service_name'] ?? $context['industry_name'] ?? $context['project_title'] ?? '';
        $hasBrandAlready = $titleToken !== '' && Str::contains(Str::lower($titleToken), Str::lower($brandName));

        if ($hasBrandAlready && Str::contains($template, '{brand_name}')) {
            return $titleToken;
        }

        $replacements = [];
        foreach (['page_title', 'service_name', 'industry_name', 'project_title', 'brand_name'] as $allowed) {
            $replacements['{'.$allowed.'}'] = (string) ($context[$allowed] ?? '');
        }

        $rendered = strtr($template, $replacements);
        $rendered = preg_replace('/\s+/', ' ', trim($rendered)) ?? $rendered;
        $rendered = preg_replace('/(\|\s*){2,}/', '| ', $rendered) ?? $rendered;

        return trim($rendered, " \t\n\r\0\x0B|-—");
    }

    /** @return array<string, mixed>|null */
    private function resolvePublicShareImage(?int $assetId, string $fallbackAlt): ?array
    {
        if ($assetId === null || $assetId <= 0) {
            return null;
        }

        $asset = MediaAsset::query()->with('media')->find($assetId);
        if ($asset === null
            || $asset->visibility !== Visibility::Public
            || $asset->asset_status !== AssetStatus::Active
            || ! $asset->isPubliclyDeliverable()) {
            return null;
        }

        $src = $asset->publicUrl('hero') ?? $asset->publicUrl('card') ?? $asset->publicUrl();
        if ($src === null) {
            return null;
        }

        return [
            'id' => $asset->id,
            'src' => $src,
            'width' => $asset->width,
            'height' => $asset->height,
            'alt' => $this->clean($asset->alt_text) ?? $fallbackAlt,
        ];
    }

    private function clean(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim(strip_tags($value));

        return $trimmed === '' ? null : $trimmed;
    }
}
