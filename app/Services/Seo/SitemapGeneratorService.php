<?php

namespace App\Services\Seo;

use App\Enums\AssetStatus;
use App\Enums\AuditEvent;
use App\Enums\PublicationStatus;
use App\Enums\RobotsMode;
use App\Enums\ServiceDestination;
use App\Enums\Visibility;
use App\Models\Admin;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Redirect;
use App\Models\SeoMetadata;
use App\Models\Service;
use App\Support\Admin\Audit;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Generates deterministic, valid XML sitemap documents containing ONLY
 * eligible published, indexable, non-confidential, non-redirecting canonical URLs.
 */
final class SitemapGeneratorService
{
    public function __construct(
        private readonly CanonicalUrlResolver $canonical,
        private readonly PublicCacheInvalidator $cacheInvalidator,
    ) {}

    public function xml(): string
    {
        return (string) Cache::remember(PublicCacheInvalidator::KEY_SITEMAP_XML, now()->addHours(6), function (): string {
            $bundle = $this->build();
            Cache::put(PublicCacheInvalidator::KEY_SITEMAP_META, $bundle['meta'], now()->addHours(6));

            return $bundle['xml'];
        });
    }

    /** @return array<string, mixed> */
    public function inspect(): array
    {
        $cached = Cache::get(PublicCacheInvalidator::KEY_SITEMAP_META);
        if (is_array($cached)) {
            return $cached;
        }

        $bundle = $this->build();
        Cache::put(PublicCacheInvalidator::KEY_SITEMAP_XML, $bundle['xml'], now()->addHours(6));
        Cache::put(PublicCacheInvalidator::KEY_SITEMAP_META, $bundle['meta'], now()->addHours(6));

        return $bundle['meta'];
    }

    /** @return array<string, mixed> */
    public function regenerate(?Admin $actor = null): array
    {
        $this->cacheInvalidator->forgetSitemap();
        $bundle = $this->build();
        Cache::put(PublicCacheInvalidator::KEY_SITEMAP_XML, $bundle['xml'], now()->addHours(6));
        Cache::put(PublicCacheInvalidator::KEY_SITEMAP_META, $bundle['meta'], now()->addHours(6));

        if ($actor !== null) {
            Audit::recordModel(
                AuditEvent::SettingsUpdated,
                'seo',
                $actor,
                null,
                'Regenerated XML sitemap cache ('.$bundle['meta']['url_count'].' eligible URLs)',
                null,
                ['url_count' => $bundle['meta']['url_count']],
            );
        }

        return $bundle['meta'];
    }

    /**
     * @return array{xml: string, meta: array<string, mixed>}
     */
    public function build(): array
    {
        $entries = [];
        $excluded = [
            'unpublished_pages' => 0,
            'noindex_pages' => 0,
            'dedicated_film_service_alias' => 0,
            'unpublished_services' => 0,
            'unpublished_industries' => 0,
            'private_or_demo_projects' => 0,
            'redirect_sources' => 0,
        ];
        $byType = ['pages' => 0, 'services' => 0, 'industries' => 0, 'portfolio' => 0, 'legal' => 0];
        $activeRedirectSources = [];

        try {
            if (Schema::hasTable('redirects')) {
                $activeRedirectSources = Redirect::query()
                    ->where('is_active', true)
                    ->pluck('source_path')
                    ->map(static fn (string $p): string => '/'.ltrim(strtolower($p), '/'))
                    ->all();
            }

            // 1. Pages (Home, About, Services, Industries, Portfolio, Film Promotions, Contact, Legal, Custom)
            if (Schema::hasTable('pages')) {
                $pages = Page::query()->with(['seo.ogImageMediaAsset.media', 'publishedRevision'])->orderBy('id')->get();
                foreach ($pages as $page) {
                    if ($page->status !== PublicationStatus::Published || $page->published_at === null) {
                        $excluded['unpublished_pages']++;

                        continue;
                    }

                    $path = $this->canonical->pathForEntity($page);
                    if (in_array($path, $activeRedirectSources, true)) {
                        $excluded['redirect_sources']++;

                        continue;
                    }

                    $seoSnap = is_array($page->publishedRevision?->snapshot['seo'] ?? null) ? $page->publishedRevision->snapshot['seo'] : null;
                    if (! $this->isRecordSitemapEligible($page->seo, $seoSnap)) {
                        $excluded['noindex_pages']++;

                        continue;
                    }

                    $lastmod = $this->effectiveLastmod($page->publishedRevision?->created_at, $page->published_at, $page->updated_at);
                    $entries[$path] = [
                        'loc' => $this->canonical->forPath($path),
                        'path' => $path,
                        'type' => $page->page_type->value === 'legal' ? 'legal' : 'page',
                        'title' => $page->title,
                        'lastmod' => $lastmod,
                        'changefreq' => $path === '/' ? 'weekly' : ($page->page_type->value === 'legal' ? 'yearly' : 'monthly'),
                        'priority' => $path === '/' ? '1.0' : (in_array($path, ['/services', '/industries', '/film-promotions', '/portfolio'], true) ? '0.9' : ($page->page_type->value === 'legal' ? '0.5' : '0.8')),
                        'image' => $this->resolveSitemapImage($page->seo, $seoSnap, $page->title),
                    ];

                    if ($page->page_type->value === 'legal') {
                        $byType['legal']++;
                    } else {
                        $byType['pages']++;
                    }
                }
            }

            // 2. Detail Services (Film & Entertainment Promotions is dedicated at /film-promotions above — NEVER duplicated!)
            if (Schema::hasTable('services')) {
                $services = Service::query()->with(['seo.ogImageMediaAsset.media', 'publishedRevision'])->ordered()->get();
                foreach ($services as $service) {
                    if ($service->destination_type === ServiceDestination::DedicatedPage) {
                        $excluded['dedicated_film_service_alias']++;

                        continue;
                    }

                    if ($service->status !== PublicationStatus::Published || $service->published_at === null) {
                        $excluded['unpublished_services']++;

                        continue;
                    }

                    $path = $this->canonical->pathForEntity($service);
                    if (in_array($path, $activeRedirectSources, true)) {
                        $excluded['redirect_sources']++;

                        continue;
                    }

                    $seoSnap = is_array($service->publishedRevision?->snapshot['seo'] ?? null) ? $service->publishedRevision->snapshot['seo'] : null;
                    if (! $this->isRecordSitemapEligible($service->seo, $seoSnap)) {
                        $excluded['noindex_pages']++;

                        continue;
                    }

                    $entries[$path] = [
                        'loc' => $this->canonical->forPath($path),
                        'path' => $path,
                        'type' => 'service',
                        'title' => $service->name,
                        'lastmod' => $this->effectiveLastmod($service->publishedRevision?->created_at, $service->published_at, $service->updated_at),
                        'changefreq' => 'monthly',
                        'priority' => '0.8',
                        'image' => $this->resolveSitemapImage($service->seo, $seoSnap, $service->name),
                    ];
                    $byType['services']++;
                }
            }

            // 3. Published Industries
            if (Schema::hasTable('industries')) {
                $industries = Industry::query()->with(['seo.ogImageMediaAsset.media', 'publishedRevision'])->ordered()->get();
                foreach ($industries as $industry) {
                    if ($industry->status !== PublicationStatus::Published || $industry->published_at === null) {
                        $excluded['unpublished_industries']++;

                        continue;
                    }

                    $path = $this->canonical->pathForEntity($industry);
                    if (in_array($path, $activeRedirectSources, true)) {
                        $excluded['redirect_sources']++;

                        continue;
                    }

                    $seoSnap = is_array($industry->publishedRevision?->snapshot['seo'] ?? null) ? $industry->publishedRevision->snapshot['seo'] : null;
                    if (! $this->isRecordSitemapEligible($industry->seo, $seoSnap)) {
                        $excluded['noindex_pages']++;

                        continue;
                    }

                    $entries[$path] = [
                        'loc' => $this->canonical->forPath($path),
                        'path' => $path,
                        'type' => 'industry',
                        'title' => $industry->name,
                        'lastmod' => $this->effectiveLastmod($industry->publishedRevision?->created_at, $industry->published_at, $industry->updated_at),
                        'changefreq' => 'monthly',
                        'priority' => '0.8',
                        'image' => $this->resolveSitemapImage($industry->seo, $seoSnap, $industry->name),
                    ];
                    $byType['industries']++;
                }
            }

            // 4. Eligible Public Non-Demo Portfolio Projects
            if (Schema::hasTable('portfolio_projects')) {
                $projects = PortfolioProject::query()->with(['seo.ogImageMediaAsset.media', 'publishedRevision'])->ordered()->get();
                foreach ($projects as $project) {
                    if ($project->status !== PublicationStatus::Published || $project->published_at === null || $project->is_demo || $project->confidentiality_level->value !== 'public') {
                        $excluded['private_or_demo_projects']++;

                        continue;
                    }

                    $path = $this->canonical->pathForEntity($project);
                    if (in_array($path, $activeRedirectSources, true)) {
                        $excluded['redirect_sources']++;

                        continue;
                    }

                    $seoSnap = is_array($project->publishedRevision?->snapshot['seo'] ?? null) ? $project->publishedRevision->snapshot['seo'] : null;
                    if (! $this->isRecordSitemapEligible($project->seo, $seoSnap)) {
                        $excluded['noindex_pages']++;

                        continue;
                    }

                    $entries[$path] = [
                        'loc' => $this->canonical->forPath($path),
                        'path' => $path,
                        'type' => 'portfolio',
                        'title' => $project->title,
                        'lastmod' => $this->effectiveLastmod($project->publishedRevision?->created_at, $project->published_at, $project->updated_at),
                        'changefreq' => 'monthly',
                        'priority' => '0.8',
                        'image' => $this->resolveSitemapImage($project->seo, $seoSnap, $project->title),
                    ];
                    $byType['portfolio']++;
                }
            }
        } catch (Throwable) {
            // Safe empty fallback before full migration.
        }

        $xmlLines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">',
        ];

        foreach ($entries as $entry) {
            $locEscaped = htmlspecialchars($entry['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xmlLines[] = '  <url>';
            $xmlLines[] = '    <loc>'.$locEscaped.'</loc>';
            if ($entry['lastmod'] !== null) {
                $xmlLines[] = '    <lastmod>'.htmlspecialchars($entry['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</lastmod>';
            }
            $xmlLines[] = '    <changefreq>'.htmlspecialchars($entry['changefreq'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</changefreq>';
            $xmlLines[] = '    <priority>'.htmlspecialchars($entry['priority'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</priority>';
            if (is_array($entry['image']) && ! empty($entry['image']['loc'])) {
                $xmlLines[] = '    <image:image>';
                $xmlLines[] = '      <image:loc>'.htmlspecialchars((string) $entry['image']['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</image:loc>';
                if (! empty($entry['image']['title'])) {
                    $xmlLines[] = '      <image:title>'.htmlspecialchars((string) $entry['image']['title'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</image:title>';
                }
                $xmlLines[] = '    </image:image>';
            }
            $xmlLines[] = '  </url>';
        }

        $xmlLines[] = '</urlset>';
        $xml = implode("\n", $xmlLines)."\n";

        return [
            'xml' => $xml,
            'meta' => [
                'sitemap_url' => $this->canonical->baseUrl().'/sitemap.xml',
                'url_count' => count($entries),
                'generated_at' => now()->toIso8601String(),
                'by_type' => $byType,
                'excluded_summary' => $excluded,
                'entries' => array_values($entries),
            ],
        ];
    }

    /** @param array<string, mixed>|null $seoSnap */
    private function isRecordSitemapEligible(?SeoMetadata $seo, ?array $seoSnap): bool
    {
        $robotsModeRaw = $seoSnap['robots_mode'] ?? ($seo?->robots_mode instanceof RobotsMode ? $seo->robots_mode->value : $seo?->robots_mode);
        if ((string) $robotsModeRaw === RobotsMode::Noindex->value) {
            return false;
        }

        if ($seoSnap !== null) {
            return (bool) ($seoSnap['include_in_sitemap'] ?? false) && (bool) ($seoSnap['robots_index'] ?? false);
        }

        if ($seo === null) {
            // Published core/catalog records without an explicit SeoMetadata row are indexable unless explicitly blocked.
            return true;
        }

        return (bool) $seo->include_in_sitemap && (bool) $seo->robots_index;
    }

    /**
     * @param  array<string, mixed>|null  $seoSnap
     * @return array{loc: string, title: string}|null
     */
    private function resolveSitemapImage(?SeoMetadata $seo, ?array $seoSnap, string $fallbackTitle): ?array
    {
        $asset = null;
        $snapAssetId = ! empty($seoSnap['og_image_media_asset_id']) ? (int) $seoSnap['og_image_media_asset_id'] : null;
        if ($snapAssetId !== null && $snapAssetId > 0) {
            $asset = MediaAsset::query()->with('media')->find($snapAssetId);
        } elseif ($seo?->ogImageMediaAsset !== null) {
            $asset = $seo->ogImageMediaAsset;
        }

        if ($asset === null
            || $asset->visibility !== Visibility::Public
            || $asset->asset_status !== AssetStatus::Active
            || ! $asset->isPubliclyDeliverable()) {
            return null;
        }

        $url = $asset->publicUrl('hero') ?? $asset->publicUrl('card') ?? $asset->publicUrl();
        if ($url === null) {
            return null;
        }

        $base = $this->canonical->baseUrl();
        $loc = str_starts_with($url, '/') ? $base.$url : $url;
        $title = trim((string) ($asset->alt_text ?: $asset->title ?: $fallbackTitle));

        return [
            'loc' => $loc,
            'title' => $title,
        ];
    }

    private function effectiveLastmod(?CarbonInterface $revisionCreated, ?CarbonInterface $publishedAt, ?CarbonInterface $updatedAt): ?string
    {
        $candidate = $revisionCreated ?? $publishedAt ?? $updatedAt;

        return $candidate?->utc()->format('Y-m-d\TH:i:s\+00:00');
    }
}
