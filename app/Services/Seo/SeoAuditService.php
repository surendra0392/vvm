<?php

namespace App\Services\Seo;

use App\Enums\AssetStatus;
use App\Enums\MenuLinkType;
use App\Enums\PublicationStatus;
use App\Enums\ServiceDestination;
use App\Enums\SettingGroup;
use App\Enums\Visibility;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Redirect;
use App\Models\SeoMetadata;
use App\Models\Service;
use App\Services\Settings\SettingsService;
use App\Support\SafeDestination;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Computes real database-driven SEO inventory rows, actionable findings (critical/warning/improvement),
 * deterministic readiness completeness metrics (never fabricated traffic/rankings), and internal link checks.
 */
final class SeoAuditService
{
    public function __construct(
        private readonly SeoMetadataResolver $metadataResolver,
        private readonly CanonicalUrlResolver $canonical,
        private readonly SitemapGeneratorService $sitemap,
        private readonly RedirectService $redirects,
        private readonly SettingsService $settings,
    ) {}

    /** @return list<array<string, mixed>> */
    public function buildInventory(): array
    {
        $rows = [];
        $activeRedirects = $this->redirects->cachedActiveMap();

        // 1. Pages (exclude film-promotions service duplicate, keep dedicated Page row)
        $pages = Page::query()->with(['seo.ogImageMediaAsset', 'publishedRevision'])->orderBy('id')->get();
        foreach ($pages as $page) {
            $type = $page->page_type->value === 'legal' ? 'legal' : 'page';
            $templateKey = match ($page->page_type->value) {
                'film-promotions' => 'film-promotions',
                'legal' => 'legal',
                default => 'page',
            };
            $path = $this->canonical->pathForEntity($page);
            $rows[] = $this->summarizeEntity(
                entityType: 'page',
                contentType: $type,
                id: $page->id,
                title: $page->title,
                slug: $page->slug,
                canonicalPath: $path,
                status: $page->status->value,
                isPubliclyEligible: $page->status === PublicationStatus::Published,
                descriptionFallback: $page->excerpt,
                seo: $page->seo,
                publishedAt: $page->published_at?->toIso8601String(),
                editUrl: "/admin/seo/metadata/page/{$page->id}",
                contentEditUrl: "/admin/pages/{$page->id}",
                templateKey: $templateKey,
                activeRedirects: $activeRedirects,
            );
        }

        // 2. Detail Services (skip dedicated Film & Entertainment Promotions since /film-promotions owns its canonical page)
        $services = Service::query()->with(['seo.ogImageMediaAsset'])->ordered()->get();
        foreach ($services as $service) {
            if ($service->destination_type === ServiceDestination::DedicatedPage) {
                continue;
            }
            $path = $this->canonical->pathForEntity($service);
            $rows[] = $this->summarizeEntity(
                entityType: 'service',
                contentType: 'service',
                id: $service->id,
                title: $service->name,
                slug: $service->slug,
                canonicalPath: $path,
                status: $service->status->value,
                isPubliclyEligible: $service->status === PublicationStatus::Published,
                descriptionFallback: $service->short_description,
                seo: $service->seo,
                publishedAt: $service->published_at?->toIso8601String(),
                editUrl: "/admin/seo/metadata/service/{$service->id}",
                contentEditUrl: "/admin/services/{$service->id}",
                templateKey: 'service',
                activeRedirects: $activeRedirects,
            );
        }

        // 3. Industries
        $industries = Industry::query()->with(['seo.ogImageMediaAsset'])->ordered()->get();
        foreach ($industries as $industry) {
            $path = $this->canonical->pathForEntity($industry);
            $rows[] = $this->summarizeEntity(
                entityType: 'industry',
                contentType: 'industry',
                id: $industry->id,
                title: $industry->name,
                slug: $industry->slug,
                canonicalPath: $path,
                status: $industry->status->value,
                isPubliclyEligible: $industry->status === PublicationStatus::Published,
                descriptionFallback: $industry->short_description,
                seo: $industry->seo,
                publishedAt: $industry->published_at?->toIso8601String(),
                editUrl: "/admin/seo/metadata/industry/{$industry->id}",
                contentEditUrl: "/admin/industries/{$industry->id}",
                templateKey: 'industry',
                activeRedirects: $activeRedirects,
            );
        }

        // 4. Portfolio Projects
        $projects = PortfolioProject::query()->with(['seo.ogImageMediaAsset'])->ordered()->get();
        foreach ($projects as $project) {
            $isEligible = $project->status === PublicationStatus::Published
                && ! $project->is_demo
                && $project->confidentiality_level->value === 'public';
            $path = $this->canonical->pathForEntity($project);
            $rows[] = $this->summarizeEntity(
                entityType: 'portfolio-project',
                contentType: 'portfolio',
                id: $project->id,
                title: $project->title,
                slug: $project->slug,
                canonicalPath: $path,
                status: $project->status->value,
                isPubliclyEligible: $isEligible,
                descriptionFallback: $project->short_description,
                seo: $project->seo,
                publishedAt: $project->published_at?->toIso8601String(),
                editUrl: "/admin/seo/metadata/portfolio-project/{$project->id}",
                contentEditUrl: "/admin/portfolio/{$project->id}",
                templateKey: 'portfolio',
                activeRedirects: $activeRedirects,
                confidentialFlag: $project->is_demo || $project->confidentiality_level->value !== 'public',
            );
        }

        // Duplicate effective title detection across published eligible records
        $titleCounts = [];
        foreach ($rows as $row) {
            if ($row['is_published']) {
                $t = Str::lower(trim((string) $row['effective_title']));
                $titleCounts[$t] = ($titleCounts[$t] ?? 0) + 1;
            }
        }
        foreach ($rows as &$row) {
            $t = Str::lower(trim((string) $row['effective_title']));
            $row['duplicate_title'] = $row['is_published'] && ($titleCounts[$t] ?? 0) > 1;
        }
        unset($row);

        return $rows;
    }

    /**
     * @return array{
     *   overview: array<string, mixed>,
     *   issues: list<array<string, mixed>>,
     *   broken_links: list<array<string, mixed>>
     * }
     */
    public function audit(): array
    {
        $inventory = $this->buildInventory();
        $sitemap = $this->sitemap->inspect();
        $redirectCount = Redirect::query()->where('is_active', true)->count();
        $chains = $this->redirects->detectChains();
        $brokenLinks = $this->checkInternalLinks();
        $seoSettings = $this->settings->group(SettingGroup::Seo->value);

        $issues = [];
        $missingExplicitTitle = 0;
        $missingExplicitDesc = 0;
        $usingFallback = 0;
        $missingSocialImg = 0;
        $publishedIndexable = 0;
        $publishedNoindex = 0;

        foreach ($inventory as $row) {
            if (! $row['is_published']) {
                if ($row['confidential'] && ($row['configured_index'] || $row['configured_sitemap'])) {
                    $issues[] = [
                        'severity' => 'critical',
                        'code' => 'confidential_index_flag',
                        'title' => "Confidential/demo project '{$row['title']}' has indexable SEO flags enabled",
                        'description' => 'Turn off indexing and sitemap eligibility for non-public portfolio records.',
                        'action_label' => 'Fix SEO Metadata',
                        'action_href' => $row['edit_url'],
                    ];
                }

                continue;
            }

            if ($row['robots_state'] === 'index') {
                $publishedIndexable++;
            } else {
                $publishedNoindex++;
            }

            if (! $row['has_explicit_title']) {
                $missingExplicitTitle++;
                $usingFallback++;
                $issues[] = [
                    'severity' => 'improvement',
                    'code' => 'fallback_title',
                    'title' => "Using template/fallback meta title on '{$row['title']}'",
                    'description' => "Effective title renders as \"{$row['effective_title']}\". Consider crafting an explicit editorial title.",
                    'action_label' => 'Edit Metadata',
                    'action_href' => $row['edit_url'],
                ];
            }

            if (! $row['has_explicit_description']) {
                $missingExplicitDesc++;
                if ($row['effective_description'] === '') {
                    $issues[] = [
                        'severity' => 'warning',
                        'code' => 'missing_description',
                        'title' => "Missing meta description on published page '{$row['title']}'",
                        'description' => 'No explicit meta description or global fallback description is available.',
                        'action_label' => 'Add Description',
                        'action_href' => $row['edit_url'],
                    ];
                }
            }

            if ($row['duplicate_title']) {
                $issues[] = [
                    'severity' => 'warning',
                    'code' => 'duplicate_title',
                    'title' => "Duplicate effective meta title on '{$row['title']}'",
                    'description' => 'Another published page shares the same meta title.',
                    'action_label' => 'Differentiate Title',
                    'action_href' => $row['edit_url'],
                ];
            }

            if (! $row['has_social_image']) {
                $missingSocialImg++;
                $issues[] = [
                    'severity' => 'warning',
                    'code' => 'missing_social_image',
                    'title' => "No Open Graph sharing image configured for '{$row['title']}'",
                    'description' => 'Assign a dedicated public social sharing asset or set a global default OG image.',
                    'action_label' => 'Assign OG Image',
                    'action_href' => $row['edit_url'],
                ];
            }

            if ($row['redirect_conflict']) {
                $issues[] = [
                    'severity' => 'critical',
                    'code' => 'canonical_redirect_conflict',
                    'title' => "Published path '{$row['canonical_path']}' has an active redirect shadowing it",
                    'description' => 'An active redirect intercepts this canonical URL. Disable the redirect or update the slug.',
                    'action_label' => 'Review Redirects',
                    'action_href' => '/admin/seo/redirects',
                ];
            }
        }

        foreach ($chains as $chain) {
            $issues[] = [
                'severity' => 'warning',
                'code' => 'redirect_chain',
                'title' => "Redirect chain: {$chain['source_path']} -> {$chain['intermediate']} -> {$chain['final_destination']}",
                'description' => 'Point source paths directly to their final destination to avoid multi-hop latency.',
                'action_label' => 'Manage Redirects',
                'action_href' => '/admin/seo/redirects',
            ];
        }

        foreach ($brokenLinks as $link) {
            $issues[] = [
                'severity' => $link['status'] === 'broken' ? 'critical' : 'warning',
                'code' => 'internal_link_'.$link['status'],
                'title' => "Navigation link '{$link['label']}' ({$link['source']}) -> {$link['target']}",
                'description' => $link['message'],
                'action_label' => 'Open Navigation Editor',
                'action_href' => '/admin/settings/navigation',
            ];
        }

        $imagesNeedingAlt = MediaAsset::query()
            ->where('visibility', Visibility::Public)
            ->where('asset_status', AssetStatus::Active)
            ->where(fn ($q) => $q->whereNull('alt_text')->orWhere('alt_text', ''))
            ->count();

        if ($imagesNeedingAlt > 0) {
            $issues[] = [
                'severity' => 'improvement',
                'code' => 'missing_alt_text',
                'title' => "{$imagesNeedingAlt} public media asset(s) are missing descriptive alt text",
                'description' => 'Add informative alt descriptions in the Media Library (or mark decorative images explicitly).',
                'action_label' => 'Open Media Library',
                'action_href' => '/admin/media',
            ];
        }

        $hasGoogleVerification = is_string($seoSettings['google_site_verification'] ?? null) && trim($seoSettings['google_site_verification']) !== '';
        $hasBingVerification = is_string($seoSettings['bing_site_verification'] ?? null) && trim($seoSettings['bing_site_verification']) !== '';

        // Deterministic configuration completeness indicator (explicitly NOT search ranking!)
        $checks = [
            ! empty($seoSettings['default_title']),
            ! empty($seoSettings['default_description']),
            ($sitemap['url_count'] ?? 0) > 0,
            count($chains) === 0,
            count(array_filter($issues, fn (array $i): bool => $i['severity'] === 'critical')) === 0,
        ];
        $completenessPct = (int) round((count(array_filter($checks)) / count($checks)) * 100);

        $overview = [
            'total_inventory_items' => count($inventory),
            'published_count' => count(array_filter($inventory, static fn (array $r): bool => $r['is_published'])),
            'draft_count' => count(array_filter($inventory, static fn (array $r): bool => ! $r['is_published'])),
            'published_indexable' => $publishedIndexable,
            'published_non_indexable' => $publishedNoindex,
            'missing_explicit_titles' => $missingExplicitTitle,
            'missing_explicit_descriptions' => $missingExplicitDesc,
            'using_fallback_metadata' => $usingFallback,
            'duplicate_titles' => count(array_filter($inventory, static fn (array $r): bool => $r['duplicate_title'])),
            'missing_social_images' => $missingSocialImg,
            'images_needing_alt' => $imagesNeedingAlt,
            'active_redirects' => $redirectCount,
            'redirect_chains' => count($chains),
            'broken_internal_links' => count($brokenLinks),
            'sitemap_url_count' => (int) ($sitemap['url_count'] ?? 0),
            'sitemap_generated_at' => $sitemap['generated_at'] ?? null,
            'allow_indexing' => (bool) ($seoSettings['allow_indexing'] ?? false),
            'environment_indexable' => app()->isProduction(),
            'verification_configured' => [
                'google' => $hasGoogleVerification,
                'bing' => $hasBingVerification,
            ],
            'configuration_completeness_pct' => $completenessPct,
            'issue_counts' => [
                'critical' => count(array_filter($issues, static fn (array $i): bool => $i['severity'] === 'critical')),
                'warning' => count(array_filter($issues, static fn (array $i): bool => $i['severity'] === 'warning')),
                'improvement' => count(array_filter($issues, static fn (array $i): bool => $i['severity'] === 'improvement')),
            ],
        ];

        usort($issues, static function (array $a, array $b): int {
            $order = ['critical' => 0, 'warning' => 1, 'improvement' => 2];

            return ($order[$a['severity']] ?? 9) <=> ($order[$b['severity']] ?? 9);
        });

        return [
            'overview' => $overview,
            'issues' => $issues,
            'broken_links' => $brokenLinks,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function checkInternalLinks(): array
    {
        $findings = [];
        $items = MenuItem::query()->with(['menu', 'linkable'])->get();

        foreach ($items as $item) {
            if (! $item->is_enabled) {
                continue;
            }
            $source = $item->menu !== null ? $item->menu->name : 'Menu';

            if (in_array($item->link_type, [MenuLinkType::InternalPage, MenuLinkType::Service, MenuLinkType::Industry, MenuLinkType::PortfolioProject], true)) {
                $target = $item->linkable;
                if (! ($target instanceof Page || $target instanceof Service || $target instanceof Industry || $target instanceof PortfolioProject)) {
                    $findings[] = [
                        'status' => 'broken',
                        'source' => $source,
                        'label' => $item->label,
                        'target' => "#{$item->linkable_id}",
                        'message' => 'Referenced target entity no longer exists.',
                    ];

                    continue;
                }

                $isPublished = $target->status === PublicationStatus::Published;
                if (! $isPublished) {
                    $findings[] = [
                        'status' => 'unpublished',
                        'source' => $source,
                        'label' => $item->label,
                        'target' => $this->canonical->pathForEntity($target),
                        'message' => 'Target record is currently in draft or archived state (hidden from public navigation until published).',
                    ];
                }
            } elseif ($item->link_type === MenuLinkType::InternalUrl) {
                $url = (string) ($item->url ?? '');
                $path = SafeDestination::path($url);
                $knownFixed = ['/', '/about', '/services', '/industries', '/portfolio', '/film-promotions', '/contact', '/privacy-policy', '/terms-and-conditions'];
                $routeMatched = in_array($path, $knownFixed, true) || str_starts_with($path, '/services/') || str_starts_with($path, '/industries/') || str_starts_with($path, '/portfolio/') || str_starts_with($path, '/pages/');
                if (! $routeMatched && Route::has('public.home')) {
                    $findings[] = [
                        'status' => 'warning',
                        'source' => $source,
                        'label' => $item->label,
                        'target' => $url,
                        'message' => 'Manual internal URL does not match a known canonical route pattern.',
                    ];
                }
            }
        }

        return $findings;
    }

    /**
     * @param  array<string, array{id: int, destination: string, status_code: int}>  $activeRedirects
     * @return array<string, mixed>
     */
    private function summarizeEntity(
        string $entityType,
        string $contentType,
        int $id,
        string $title,
        string $slug,
        string $canonicalPath,
        string $status,
        bool $isPubliclyEligible,
        ?string $descriptionFallback,
        ?SeoMetadata $seo,
        ?string $publishedAt,
        string $editUrl,
        string $contentEditUrl,
        string $templateKey,
        array $activeRedirects,
        bool $confidentialFlag = false,
    ): array {
        $resolved = $this->metadataResolver->resolve(
            seoSnap: null,
            liveSeo: $seo,
            contentTitle: $title,
            contentDescription: $descriptionFallback,
            path: $canonicalPath,
            templateKey: $templateKey,
        );

        $robotsMode = $seo !== null ? $seo->robots_mode->value : 'inherit';
        $configuredIndex = $seo === null ? true : ($robotsMode !== 'noindex' && (bool) $seo->robots_index);
        $configuredSitemap = $seo === null ? true : ((bool) $seo->include_in_sitemap && $configuredIndex);

        $redirectConflict = isset($activeRedirects[$this->canonical->normalizePath($canonicalPath)]);

        $publishedAtValue = $publishedAt ?? null;

        return [
            'id' => $id,
            'entity_type' => $entityType,
            'content_type' => $contentType,
            'title' => $title,
            'slug' => $slug,
            'canonical_path' => $canonicalPath,
            'canonical_url' => $resolved['canonical'],
            'status' => $status,
            'is_published' => $status === PublicationStatus::Published->value && $isPubliclyEligible,
            'confidential' => $confidentialFlag,
            'effective_title' => $resolved['title'],
            'effective_description' => $resolved['description'],
            'has_explicit_title' => $seo?->meta_title !== null && trim($seo->meta_title) !== '',
            'has_explicit_description' => $seo?->meta_description !== null && trim($seo->meta_description) !== '',
            'has_social_image' => $resolved['og_image'] !== null,
            'robots_state' => $configuredIndex ? 'index' : 'noindex',
            'configured_index' => $configuredIndex,
            'configured_sitemap' => $configuredSitemap && $isPubliclyEligible && ! $redirectConflict,
            'effective_production_indexable' => $resolved['robots_index'],
            'sources' => $resolved['sources'],
            'redirect_conflict' => $redirectConflict,
            'published_at' => $publishedAtValue,
            'edit_url' => $editUrl,
            'content_edit_url' => $contentEditUrl,
            'duplicate_title' => false,
        ];
    }
}
