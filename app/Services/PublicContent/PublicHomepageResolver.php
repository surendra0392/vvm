<?php

namespace App\Services\PublicContent;

use App\Enums\SectionType;
use App\Enums\SettingGroup;
use App\Models\Admin;
use App\Models\ContentRevision;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Service;
use App\Services\Editorial\ContentGraphService;
use App\Services\Media\MediaService;
use App\Services\RichText\RichTextSanitizer;
use App\Services\Settings\SettingsService;
use App\Support\SafeDestination;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Authoritative homepage data assembler for both public rendering (`GET /`)
 * and authorized administrator previews (`/admin/pages/{page}/preview`).
 */
final class PublicHomepageResolver
{
    public function __construct(
        private readonly PublicContentResolver $contentResolver,
        private readonly ContentGraphService $graph,
        private readonly MediaService $media,
        private readonly RichTextSanitizer $richText,
        private readonly SettingsService $settings,
    ) {}

    /** @return array<string, mixed> */
    public function resolvePublic(): array
    {
        $seo = $this->defaultSafeSeo();
        $emptyCollections = [
            'services' => [],
            'industries' => [],
            'portfolio' => [],
            'film_campaigns' => [],
            'clients' => [],
            'partners' => [],
            'testimonials' => [],
        ];

        try {
            if (! Schema::hasTable('pages')) {
                return [
                    'is_published' => false,
                    'has_hero' => false,
                    'preview_uses_draft_catalog' => false,
                    'page' => null,
                    'sections' => [],
                    'collections' => $emptyCollections,
                    'seo' => $seo,
                    'json_ld' => $this->buildJsonLd($seo),
                ];
            }

            $page = $this->contentResolver->resolvePage('home');
            if ($page === null) {
                return [
                    'is_published' => false,
                    'has_hero' => false,
                    'preview_uses_draft_catalog' => false,
                    'page' => null,
                    'sections' => [],
                    'collections' => $emptyCollections,
                    'seo' => $seo,
                    'json_ld' => $this->buildJsonLd($seo),
                ];
            }

            $services = $this->enrichServices($this->contentResolver->resolveServices());
            $industries = $this->enrichIndustries($this->contentResolver->resolveIndustries());
            $portfolio = $this->enrichPortfolio($this->contentResolver->resolvePortfolioProjects());
            $filmCampaigns = $this->enrichFilmCampaigns($this->contentResolver->resolveFilmCampaigns());
            $socialProof = $this->contentResolver->resolveSocialProof();

            $rawSections = is_array($page['sections'] ?? null) ? array_values($page['sections']) : [];
            /** @var list<array<string, mixed>> $typedSections */
            $typedSections = array_values(array_filter($rawSections, static fn (mixed $s): bool => is_array($s)));
            $sections = $this->finalizeSections($typedSections, count($portfolio) > 0);
            $portfolioLimit = $this->resolvePortfolioLimit($sections);
            $resolvedSeo = is_array($page['seo'] ?? null) ? $page['seo'] : $seo;

            return [
                'is_published' => true,
                'has_hero' => $this->hasHeroSection($sections),
                'preview_uses_draft_catalog' => false,
                'page' => [
                    'id' => $page['id'],
                    'title' => $page['title'],
                    'slug' => $page['slug'],
                    'published_at' => $page['published_at'] ?? null,
                ],
                'sections' => $sections,
                'collections' => [
                    'services' => $services,
                    'industries' => $industries,
                    'portfolio' => array_slice($portfolio, 0, $portfolioLimit),
                    'film_campaigns' => $filmCampaigns,
                    'clients' => $socialProof['clients'],
                    'partners' => $socialProof['partners'],
                    'testimonials' => $socialProof['testimonials'],
                ],
                'seo' => $resolvedSeo,
                'json_ld' => $this->buildJsonLd($resolvedSeo, $services),
            ];
        } catch (Throwable) {
            return [
                'is_published' => false,
                'has_hero' => false,
                'preview_uses_draft_catalog' => false,
                'page' => null,
                'sections' => [],
                'collections' => $emptyCollections,
                'seo' => $seo,
                'json_ld' => $this->buildJsonLd($seo),
            ];
        }
    }

    /**
     * Resolve complete homepage composition for authorized Admin Preview
     * (supporting working draft or historical/published snapshots + private draft media).
     *
     * @return array<string, mixed>
     */
    public function resolveAdminPreview(Page $page, Admin $admin, ?ContentRevision $revision = null): array
    {
        $snapshot = $revision !== null && ($revision->snapshot['schema_version'] ?? 1) >= 2
            ? $revision->snapshot
            : $this->graph->captureSnapshot($page);

        $rawSections = is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : [];
        $projectedSections = [];

        foreach ($rawSections as $section) {
            if (! is_array($section) || ! ($section['is_enabled'] ?? true)) {
                continue;
            }

            $items = [];
            foreach (is_array($section['items'] ?? null) ? $section['items'] : [] as $item) {
                if (! is_array($item) || ! ($item['is_enabled'] ?? true)) {
                    continue;
                }

                $items[] = [
                    'item_type' => (string) ($item['item_type'] ?? 'text'),
                    'title' => $item['title'] ?? null,
                    'subtitle' => $item['subtitle'] ?? null,
                    'description' => $item['description'] ?? null,
                    'body_nodes' => $this->richText->toAst(is_string($item['body'] ?? null) ? $item['body'] : null),
                    'icon_key' => $item['icon_key'] ?? null,
                    'cta' => $this->contentResolver->resolveCta(
                        is_string($item['link_label'] ?? null) ? $item['link_label'] : null,
                        is_string($item['link_url'] ?? null) ? $item['link_url'] : null,
                    ),
                    'config' => $this->contentResolver->projectSafeConfiguration(
                        is_array($item['configuration'] ?? null) ? $item['configuration'] : null,
                        true,
                    ),
                    'media' => $this->projectAdminPreviewMediaList(
                        is_array($item['media_assignments'] ?? null) ? $item['media_assignments'] : [],
                        $admin,
                    ),
                ];
            }

            $projectedSections[] = [
                'section_key' => (string) ($section['section_key'] ?? ''),
                'section_type' => (string) ($section['section_type'] ?? 'custom_structured'),
                'eyebrow' => $section['eyebrow'] ?? null,
                'heading' => $section['heading'] ?? null,
                'subheading' => $section['subheading'] ?? null,
                'description' => $section['description'] ?? null,
                'body_nodes' => $this->richText->toAst(is_string($section['body'] ?? null) ? $section['body'] : null),
                'layout_variant' => $section['layout_variant'] ?? null,
                'theme_variant' => (string) ($section['theme_variant'] ?? 'default'),
                'config' => $this->contentResolver->projectSafeConfiguration(
                    is_array($section['configuration'] ?? null) ? $section['configuration'] : null,
                ),
                'items' => $items,
                'reusable_blocks' => [],
                'media' => $this->projectAdminPreviewMediaList(
                    is_array($section['media_assignments'] ?? null) ? $section['media_assignments'] : [],
                    $admin,
                ),
            ];
        }

        $publishedServices = $this->contentResolver->resolveServices();
        $usesDraftCatalog = false;
        if ($publishedServices === []) {
            $usesDraftCatalog = true;
            $services = $this->resolvePreviewServices($admin);
        } else {
            $services = $this->enrichServices($publishedServices);
        }

        $publishedIndustries = $this->contentResolver->resolveIndustries();
        if ($publishedIndustries === []) {
            $usesDraftCatalog = true;
            $industries = $this->resolvePreviewIndustries($admin);
        } else {
            $industries = $this->enrichIndustries($publishedIndustries);
        }

        // Strict confidentiality & approval rules remain active even in Admin Homepage Preview.
        $portfolio = $this->enrichPortfolio($this->contentResolver->resolvePortfolioProjects());
        $filmCampaigns = $this->enrichFilmCampaigns($this->contentResolver->resolveFilmCampaigns());
        $socialProof = $this->contentResolver->resolveSocialProof();

        $sections = $this->finalizeSections($projectedSections, count($portfolio) > 0);
        $portfolioLimit = $this->resolvePortfolioLimit($sections);
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $seo = $this->defaultSafeSeo();

        return [
            'is_published' => true,
            'has_hero' => $this->hasHeroSection($sections),
            'preview_uses_draft_catalog' => $usesDraftCatalog,
            'page' => [
                'id' => $page->id,
                'title' => (string) ($attrs['title'] ?? $page->title),
                'slug' => $page->slug,
                'published_at' => $page->published_at?->utc()->toIso8601String(),
            ],
            'sections' => $sections,
            'collections' => [
                'services' => $services,
                'industries' => $industries,
                'portfolio' => array_slice($portfolio, 0, $portfolioLimit),
                'film_campaigns' => $filmCampaigns,
                'clients' => $socialProof['clients'],
                'partners' => $socialProof['partners'],
                'testimonials' => $socialProof['testimonials'],
            ],
            'seo' => $seo,
            'json_ld' => $this->buildJsonLd($seo),
        ];
    }

    /** @return array<string, mixed> */
    private function defaultSafeSeo(): array
    {
        return [
            'title' => config()->string('app.name'),
            'description' => 'Visual Vibe Media is a creative, digital marketing, media production and film promotions agency.',
            'canonical' => rtrim(config()->string('site.canonical_url'), '/').'/',
            'robots_index' => false,
            'robots_follow' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $seo
     * @param  list<array<string, mixed>>  $services
     * @return list<array<string, mixed>>
     */
    private function buildJsonLd(array $seo, array $services = []): array
    {
        $base = rtrim(config()->string('site.canonical_url'), '/');
        $canonical = $base.'/';
        $name = config()->string('app.name');
        $email = config()->string('site.email');

        $companySettings = [];
        $socialSettings = [];
        try {
            $companySettings = $this->settings->group(SettingGroup::Company->value);
            $socialSettings = $this->settings->group(SettingGroup::SocialMedia->value);
        } catch (Throwable) {
            // Safe static fallback before settings table initialization.
        }

        $sameAs = [];
        foreach (['instagram', 'facebook', 'linkedin', 'youtube', 'x'] as $platform) {
            $raw = $socialSettings[$platform] ?? null;
            if (is_string($raw) && SafeDestination::external(trim($raw))) {
                $sameAs[] = trim($raw);
            }
        }

        $contactPoint = [
            '@type' => 'ContactPoint',
            'contactType' => 'customer service',
            'email' => $email,
            'availableLanguage' => ['English'],
        ];
        if (is_string($companySettings['phone_number'] ?? null) && trim($companySettings['phone_number']) !== '') {
            $contactPoint['telephone'] = trim($companySettings['phone_number']);
        }

        $organization = [
            '@context' => 'https://schema.org',
            '@type' => ['Organization', 'ProfessionalService'],
            '@id' => $canonical.'#organization',
            'name' => $name,
            'url' => $canonical,
            'email' => 'mailto:'.$email,
            'slogan' => config()->string('site.tagline'),
            'description' => (string) ($seo['description'] ?? ''),
            'logo' => $base.'/images/brand/vvm-logo-light.png',
            'contactPoint' => [$contactPoint],
        ];

        $ogSrc = is_array($seo['og_image'] ?? null) ? ($seo['og_image']['src'] ?? null) : null;
        if (is_string($ogSrc) && $ogSrc !== '') {
            $organization['image'] = str_starts_with($ogSrc, '/') ? $base.$ogSrc : $ogSrc;
        }
        if ($sameAs !== []) {
            $organization['sameAs'] = $sameAs;
        }

        $offerNames = [];
        $offerCatalogItems = [];
        foreach ($services as $service) {
            $svcName = is_string($service['name'] ?? null) ? trim($service['name']) : '';
            if ($svcName === '') {
                continue;
            }
            $offerNames[] = $svcName;
            $svcHref = is_string($service['href'] ?? null) ? $service['href'] : '';
            $item = [
                '@type' => 'Offer',
                'itemOffered' => [
                    '@type' => 'Service',
                    'name' => $svcName,
                ],
            ];
            if ($svcHref !== '') {
                $item['itemOffered']['url'] = str_starts_with($svcHref, '/') ? $base.$svcHref : $svcHref;
            }
            $offerCatalogItems[] = $item;
        }
        if ($offerNames !== []) {
            $organization['knowsAbout'] = $offerNames;
            $organization['hasOfferCatalog'] = [
                '@type' => 'OfferCatalog',
                'name' => 'Creative, Digital Marketing, Media Production & Film Promotion Services',
                'itemListElement' => $offerCatalogItems,
            ];
        }

        return [
            $organization,
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                '@id' => $canonical.'#website',
                'name' => $name,
                'url' => $canonical,
                'inLanguage' => 'en-IN',
                'description' => (string) ($seo['description'] ?? ''),
                'publisher' => ['@id' => $canonical.'#organization'],
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private function finalizeSections(array $sections, bool $hasPortfolio): array
    {
        $sectionKeys = array_values(array_filter(array_map(
            static fn (array $s): string => (string) ($s['section_key'] ?? ''),
            $sections,
        )));

        foreach ($sections as &$section) {
            if (! is_array($section['items'] ?? null)) {
                continue;
            }

            foreach ($section['items'] as &$item) {
                if (! is_array($item)) {
                    continue;
                }

                if (is_array($item['cta'] ?? null)) {
                    $item['cta'] = $this->applyPhasedCtaAvailability($item['cta'], $sectionKeys, $hasPortfolio);
                }

                if (is_array($item['config']['secondary_cta'] ?? null)) {
                    $item['config']['secondary_cta'] = $this->applyPhasedCtaAvailability(
                        $item['config']['secondary_cta'],
                        $sectionKeys,
                        $hasPortfolio,
                    );
                }

                // Preserve slide focal hints if asset focal point is still centered default (0.5, 0.5).
                $focalX = $item['config']['focal_x'] ?? null;
                $focalY = $item['config']['focal_y'] ?? null;
                if (($focalX !== null || $focalY !== null) && is_array($item['media']['hero'][0] ?? null)) {
                    $currentFocal = $item['media']['hero'][0]['focal_point'] ?? ['x' => 0.5, 'y' => 0.5];
                    if (abs((float) ($currentFocal['x'] ?? 0.5) - 0.5) < 0.001 && abs((float) ($currentFocal['y'] ?? 0.5) - 0.5) < 0.001) {
                        $item['media']['hero'][0]['focal_point'] = [
                            'x' => is_numeric($focalX) ? (float) $focalX : 0.5,
                            'y' => is_numeric($focalY) ? (float) $focalY : 0.5,
                        ];
                    }
                }
            }
            unset($item);
        }
        unset($section);

        return $sections;
    }

    /**
     * Respects phased route availability so unfinished public routes never render 404 navigation dead ends.
     *
     * @param  array<string, mixed>  $cta
     * @param  list<string>  $sectionKeys
     * @return array<string, mixed>
     */
    private function applyPhasedCtaAvailability(array $cta, array $sectionKeys, bool $hasPortfolio): array
    {
        $href = (string) ($cta['href'] ?? '');
        $normalized = '/'.ltrim(explode('?', explode('#', $href)[0])[0], '/');
        if ($normalized === '//') {
            $normalized = '/';
        }

        if ($normalized === '/contact') {
            if (Route::has('public.contact.show')) {
                $cta['available'] = true;

                return $cta;
            }

            return [
                'label' => $cta['label'],
                'href' => 'mailto:'.config()->string('site.email'),
                'target' => '_self',
                'rel' => null,
                'is_external' => true,
                'available' => true,
            ];
        }

        $sectionAnchorMap = [
            '/about' => ['route' => 'public.about', 'anchor' => '#who-we-are', 'section' => 'who-we-are'],
            '/services' => ['route' => 'public.services.index', 'anchor' => '#our-services', 'section' => 'our-services'],
            '/industries' => ['route' => 'public.industries.index', 'anchor' => '#industries-we-serve', 'section' => 'industries-we-serve'],
            '/film-promotions' => ['route' => 'public.film-promotions', 'anchor' => '#film-promotions-spotlight', 'section' => 'film-promotions-spotlight'],
            '/portfolio' => ['route' => 'public.portfolio.index', 'anchor' => '#selected-work', 'section' => 'selected-work'],
        ];

        if (isset($sectionAnchorMap[$normalized])) {
            $rule = $sectionAnchorMap[$normalized];
            if (Route::has($rule['route'])) {
                $cta['available'] = true;

                return $cta;
            }

            if ($normalized === '/portfolio' && ! $hasPortfolio) {
                $cta['available'] = false;

                return $cta;
            }

            if (in_array($rule['section'], $sectionKeys, true)) {
                $cta['href'] = $rule['anchor'];
                $cta['available'] = true;

                return $cta;
            }

            $cta['available'] = false;

            return $cta;
        }

        $cta['available'] = $cta['available'] ?? true;

        return $cta;
    }

    /**
     * @param  list<array<string, mixed>>  $services
     * @return list<array<string, mixed>>
     */
    private function enrichServices(array $services): array
    {
        $detailExists = Route::has('public.services.show');
        $filmExists = Route::has('public.film-promotions');

        return array_map(static function (array $service) use ($detailExists, $filmExists): array {
            $isDedicated = ($service['destination_type'] ?? 'detail') === 'dedicated_page';
            $service['available'] = $isDedicated ? $filmExists : $detailExists;

            return $service;
        }, $services);
    }

    /**
     * @param  list<array<string, mixed>>  $industries
     * @return list<array<string, mixed>>
     */
    private function enrichIndustries(array $industries): array
    {
        $detailExists = Route::has('public.industries.show');

        return array_map(static function (array $industry) use ($detailExists): array {
            $industry['available'] = $detailExists;

            return $industry;
        }, $industries);
    }

    /**
     * @param  list<array<string, mixed>>  $projects
     * @return list<array<string, mixed>>
     */
    private function enrichPortfolio(array $projects): array
    {
        $detailExists = Route::has('public.portfolio.show');

        return array_map(static function (array $project) use ($detailExists): array {
            $project['available'] = $detailExists;

            return $project;
        }, $projects);
    }

    /**
     * @param  list<array<string, mixed>>  $campaigns
     * @return list<array<string, mixed>>
     */
    private function enrichFilmCampaigns(array $campaigns): array
    {
        $filmExists = Route::has('public.film-promotions');

        return array_map(static function (array $campaign) use ($filmExists): array {
            $campaign['available'] = $filmExists;

            return $campaign;
        }, $campaigns);
    }

    /** @return list<array<string, mixed>> */
    private function resolvePreviewServices(Admin $admin): array
    {
        return array_values(Service::query()
            ->ordered()
            ->with(['mediaAssignments.mediaAsset.media'])
            ->get()
            ->map(function (Service $service) use ($admin): array {
                $href = $service->destination_type->value === 'dedicated_page'
                    ? ($service->destination_url ?? '/film-promotions')
                    : '/services/'.$service->slug;
                $cardAssignment = $service->mediaAssignments->firstWhere('collection_key.value', 'card')
                    ?? $service->mediaAssignments->first();
                $cardMedia = ($cardAssignment !== null && $cardAssignment->mediaAsset !== null && $this->media->canAdminAccessAsset($admin, $cardAssignment->mediaAsset))
                    ? $this->contentResolver->resolveAdminPreviewMediaDescriptor(
                        $cardAssignment->mediaAsset,
                        $cardAssignment->alt_text_override,
                        $cardAssignment->caption_override,
                    )
                    : null;

                return [
                    'id' => $service->id,
                    'name' => $service->name,
                    'slug' => $service->slug,
                    'short_description' => $service->short_description,
                    'icon_key' => $service->icon_key,
                    'destination_type' => $service->destination_type->value,
                    'href' => $href,
                    'is_featured' => $service->is_featured,
                    'available' => false,
                    'card_media' => $cardMedia,
                ];
            })
            ->values()
            ->all());
    }

    /** @return list<array<string, mixed>> */
    private function resolvePreviewIndustries(Admin $admin): array
    {
        return array_values(Industry::query()
            ->ordered()
            ->with(['mediaAssignments.mediaAsset.media'])
            ->get()
            ->map(function (Industry $industry) use ($admin): array {
                $cardAssignment = $industry->mediaAssignments->firstWhere('collection_key.value', 'card')
                    ?? $industry->mediaAssignments->first();
                $cardMedia = ($cardAssignment !== null && $cardAssignment->mediaAsset !== null && $this->media->canAdminAccessAsset($admin, $cardAssignment->mediaAsset))
                    ? $this->contentResolver->resolveAdminPreviewMediaDescriptor(
                        $cardAssignment->mediaAsset,
                        $cardAssignment->alt_text_override,
                        $cardAssignment->caption_override,
                    )
                    : null;

                return [
                    'id' => $industry->id,
                    'name' => $industry->name,
                    'slug' => $industry->slug,
                    'short_description' => $industry->short_description,
                    'icon_key' => $industry->icon_key,
                    'href' => '/industries/'.$industry->slug,
                    'is_featured' => $industry->is_featured,
                    'available' => false,
                    'card_media' => $cardMedia,
                ];
            })
            ->values()
            ->all());
    }

    /**
     * @param  array<mixed>  $assignments
     * @return array<string, list<array<string, mixed>>>
     */
    private function projectAdminPreviewMediaList(array $assignments, Admin $admin): array
    {
        $ids = array_values(array_unique(array_filter(array_map(
            static fn (mixed $a): int => is_array($a) ? (int) ($a['media_asset_id'] ?? 0) : 0,
            $assignments,
        ))));

        $assets = $ids !== [] ? MediaAsset::query()->with('media')->whereKey($ids)->get()->keyBy('id') : collect();
        $grouped = [];

        foreach ($assignments as $row) {
            if (! is_array($row)) {
                continue;
            }
            $col = (string) ($row['collection_key'] ?? 'gallery');
            /** @var MediaAsset|null $asset */
            $asset = $assets->get((int) ($row['media_asset_id'] ?? 0));
            if ($asset === null || (! $asset->isPubliclyDeliverable() && ! $this->media->canAdminAccessAsset($admin, $asset))) {
                continue;
            }

            $descriptor = $this->contentResolver->resolveAdminPreviewMediaDescriptor(
                $asset,
                is_string($row['alt_text_override'] ?? null) ? $row['alt_text_override'] : null,
                is_string($row['caption_override'] ?? null) ? $row['caption_override'] : null,
            );

            if ($descriptor !== null) {
                $grouped[$col][] = $descriptor;
            }
        }

        return $grouped;
    }

    /** @param list<array<string, mixed>> $sections */
    private function hasHeroSection(array $sections): bool
    {
        foreach ($sections as $section) {
            if (($section['section_type'] ?? null) === SectionType::Hero->value) {
                return true;
            }
        }

        return false;
    }

    /** @param list<array<string, mixed>> $sections */
    private function resolvePortfolioLimit(array $sections): int
    {
        foreach ($sections as $section) {
            if (in_array($section['section_type'] ?? '', [SectionType::PortfolioShowcase->value, SectionType::FeaturedProjects->value], true)) {
                $max = $section['config']['max_items'] ?? null;
                if (is_numeric($max)) {
                    return max(1, min(12, (int) $max));
                }
            }
        }

        return 4;
    }
}
