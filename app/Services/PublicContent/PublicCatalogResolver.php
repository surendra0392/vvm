<?php

namespace App\Services\PublicContent;

use App\Enums\SectionType;
use App\Enums\ServiceDestination;
use App\Models\Admin;
use App\Models\ContentRevision;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\ReusableBlock;
use App\Models\Service;
use App\Services\Editorial\ContentGraphService;
use App\Services\Media\MediaService;
use App\Services\RichText\RichTextSanitizer;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Authoritative Phase 09L public assembler for About Us, Services Overview,
 * Individual Service Detail, Industries Overview, and Individual Industry Detail pages
 * (both public published rendering and authorized Admin Previews).
 */
final class PublicCatalogResolver
{
    public function __construct(
        private readonly PublicContentResolver $contentResolver,
        private readonly ContentGraphService $graph,
        private readonly MediaService $media,
        private readonly RichTextSanitizer $richText,
    ) {}

    /** @return array<string, mixed> */
    public function resolveAboutPublic(): array
    {
        $seo = $this->defaultSeo('About Us | '.config()->string('app.name'), 'Multidisciplinary creative, digital marketing, media production and film promotions agency.', '/about');
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'About Us', 'href' => '/about', 'available' => true],
        ];

        try {
            if (! Schema::hasTable('pages')) {
                return $this->emptyPagePayload($seo, $breadcrumbs);
            }

            $page = $this->contentResolver->resolvePage('about');
            if ($page === null) {
                return $this->emptyPagePayload($seo, $breadcrumbs);
            }

            $rawSections = is_array($page['sections'] ?? null) ? array_values($page['sections']) : [];
            $sections = $this->finalizeSections(array_values(array_filter($rawSections, 'is_array')));
            $services = $this->enrichServices($this->contentResolver->resolveServices());
            $socialProof = $this->contentResolver->resolveSocialProof();
            $resolvedSeo = is_array($page['seo'] ?? null) ? $page['seo'] : $seo;

            return [
                'is_published' => true,
                'has_hero' => $this->hasHeroSection($sections),
                'page' => [
                    'id' => $page['id'],
                    'title' => $page['title'],
                    'slug' => $page['slug'],
                    'published_at' => $page['published_at'] ?? null,
                ],
                'breadcrumbs' => $breadcrumbs,
                'sections' => $sections,
                'services' => $services,
                'clients' => $socialProof['clients'],
                'partners' => $socialProof['partners'],
                'testimonials' => $socialProof['testimonials'],
                'contextual_cta' => $this->buildContextualEnquiryCta('Start a Project'),
                'seo' => $resolvedSeo,
                'json_ld' => $this->buildAboutJsonLd($breadcrumbs, $resolvedSeo),
            ];
        } catch (Throwable) {
            return $this->emptyPagePayload($seo, $breadcrumbs);
        }
    }

    /** @return array<string, mixed> */
    public function resolveAboutAdminPreview(Page $page, Admin $admin, ?ContentRevision $revision = null): array
    {
        $snapshot = $this->snapshotForPage($page, $revision);
        $sections = $this->projectAdminSections($snapshot, $admin);
        $services = $this->catalogServicesForPreview($admin);
        $socialProof = $this->contentResolver->resolveSocialProof();
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'About Us', 'href' => '/about', 'available' => true],
        ];
        $seo = $this->defaultSeo('About Us | '.config()->string('app.name'), 'Authorized preview of About Us.', '/about');

        return [
            'is_published' => true,
            'has_hero' => $this->hasHeroSection($sections),
            'page' => [
                'id' => $page->id,
                'title' => (string) ($attrs['title'] ?? $page->title),
                'slug' => $page->slug,
                'published_at' => $page->published_at?->utc()->toIso8601String(),
            ],
            'breadcrumbs' => $breadcrumbs,
            'sections' => $sections,
            'services' => $services,
            'clients' => $socialProof['clients'],
            'partners' => $socialProof['partners'],
            'testimonials' => $socialProof['testimonials'],
            'contextual_cta' => $this->buildContextualEnquiryCta('Start a Project'),
            'seo' => $seo,
            'json_ld' => [],
        ];
    }

    /** @return array<string, mixed> */
    public function resolveServicesIndexPublic(): array
    {
        $seo = $this->defaultSeo('Services | '.config()->string('app.name'), 'Integrated digital marketing, creative media production and film promotions services.', '/services');
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Services', 'href' => '/services', 'available' => true],
        ];

        try {
            $services = $this->enrichServices($this->contentResolver->resolveServices());
            $industries = $this->enrichIndustries($this->contentResolver->resolveIndustries());
            $portfolio = $this->enrichPortfolio($this->contentResolver->resolvePortfolioProjects());

            $page = Schema::hasTable('pages') ? $this->contentResolver->resolvePage('services') : null;
            if ($page === null) {
                return [
                    'is_published' => false,
                    'has_hero' => false,
                    'page' => null,
                    'breadcrumbs' => $breadcrumbs,
                    'sections' => [],
                    'services' => $services,
                    'industries' => $industries,
                    'portfolio' => array_slice($portfolio, 0, 4),
                    'faqs' => [],
                    'contextual_cta' => $this->buildContextualEnquiryCta('Discuss Your Project'),
                    'seo' => $seo,
                    'json_ld' => [$this->buildBreadcrumbJsonLd($breadcrumbs)],
                ];
            }

            $rawSections = is_array($page['sections'] ?? null) ? array_values($page['sections']) : [];
            $sections = $this->finalizeSections(array_values(array_filter($rawSections, 'is_array')));
            /** @var list<array<string, mixed>> $faqs */
            $faqs = is_array($page['faqs'] ?? null) ? array_values(array_filter($page['faqs'], 'is_array')) : [];
            $resolvedSeo = is_array($page['seo'] ?? null) ? $page['seo'] : $seo;

            return [
                'is_published' => true,
                'has_hero' => $this->hasHeroSection($sections),
                'page' => [
                    'id' => $page['id'],
                    'title' => $page['title'],
                    'slug' => $page['slug'],
                    'published_at' => $page['published_at'] ?? null,
                ],
                'breadcrumbs' => $breadcrumbs,
                'sections' => $sections,
                'services' => $services,
                'industries' => $industries,
                'portfolio' => array_slice($portfolio, 0, 4),
                'faqs' => $faqs,
                'contextual_cta' => $this->buildContextualEnquiryCta('Discuss Your Requirements'),
                'seo' => $resolvedSeo,
                'json_ld' => $this->buildCollectionJsonLd($breadcrumbs, $resolvedSeo, $services, $faqs),
            ];
        } catch (Throwable) {
            return [
                'is_published' => false,
                'has_hero' => false,
                'page' => null,
                'breadcrumbs' => $breadcrumbs,
                'sections' => [],
                'services' => [],
                'industries' => [],
                'portfolio' => [],
                'faqs' => [],
                'contextual_cta' => $this->buildContextualEnquiryCta('Discuss Your Project'),
                'seo' => $seo,
                'json_ld' => [$this->buildBreadcrumbJsonLd($breadcrumbs)],
            ];
        }
    }

    /** @return array<string, mixed> */
    public function resolveServicesIndexAdminPreview(Page $page, Admin $admin, ?ContentRevision $revision = null): array
    {
        $snapshot = $this->snapshotForPage($page, $revision);
        $sections = $this->projectAdminSections($snapshot, $admin);
        $services = $this->catalogServicesForPreview($admin);
        $industries = $this->catalogIndustriesForPreview($admin);
        $portfolio = $this->enrichPortfolio($this->contentResolver->resolvePortfolioProjects());
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];
        $faqIds = is_array($rels['faq_ids'] ?? null) ? $rels['faq_ids'] : $page->faqAssignments()->pluck('faq_id')->all();
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Services', 'href' => '/services', 'available' => true],
        ];
        $seo = $this->defaultSeo('Services | '.config()->string('app.name'), 'Authorized preview of Services overview.', '/services');

        return [
            'is_published' => true,
            'has_hero' => $this->hasHeroSection($sections),
            'page' => [
                'id' => $page->id,
                'title' => (string) ($attrs['title'] ?? $page->title),
                'slug' => $page->slug,
                'published_at' => $page->published_at?->utc()->toIso8601String(),
            ],
            'breadcrumbs' => $breadcrumbs,
            'sections' => $sections,
            'services' => $services,
            'industries' => $industries,
            'portfolio' => array_slice($portfolio, 0, 4),
            'faqs' => $this->resolveAdminPreviewFaqs($faqIds),
            'contextual_cta' => $this->buildContextualEnquiryCta('Discuss Your Requirements'),
            'seo' => $seo,
            'json_ld' => [],
        ];
    }

    /** @return array<string, mixed>|null */
    public function resolveServiceShowPublic(string $slug): ?array
    {
        $resolved = $this->contentResolver->resolveService($slug);
        if ($resolved === null) {
            return null;
        }

        if (isset($resolved['redirect_to'])) {
            return [
                'redirect_to' => (string) $resolved['redirect_to'],
                'route_available' => Route::has('public.film-promotions'),
            ];
        }

        $sections = $this->finalizeSections(array_values(array_filter(is_array($resolved['sections'] ?? null) ? $resolved['sections'] : [], 'is_array')), $slug, null);
        $industries = $this->enrichIndustries(array_values(array_filter(is_array($resolved['industries'] ?? null) ? $resolved['industries'] : [], 'is_array')));

        $explicitRelated = $this->enrichServices(array_values(array_filter(is_array($resolved['related_services'] ?? null) ? $resolved['related_services'] : [], 'is_array')));
        if ($explicitRelated === []) {
            $explicitRelated = array_slice(
                array_values(array_filter(
                    $this->enrichServices($this->contentResolver->resolveServices()),
                    static fn (array $item): bool => ($item['slug'] ?? '') !== $slug,
                )),
                0,
                3,
            );
        }

        $portfolio = $this->enrichPortfolio(array_values(array_filter(is_array($resolved['portfolio_projects'] ?? null) ? $resolved['portfolio_projects'] : [], 'is_array')));
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Services', 'href' => '/services', 'available' => Route::has('public.services.index')],
            ['label' => (string) $resolved['name'], 'href' => '/services/'.$slug, 'available' => true],
        ];
        $seo = is_array($resolved['seo'] ?? null) ? $resolved['seo'] : $this->defaultSeo($resolved['name'].' | '.config()->string('app.name'), (string) ($resolved['short_description'] ?? ''), '/services/'.$slug);
        $contextualCta = $this->buildContextualEnquiryCta(
            'Discuss Your '.$resolved['name'].' Requirements',
            $slug,
            null,
            'Enquiry: '.$resolved['name'],
        );

        $faqs = is_array($resolved['faqs'] ?? null) ? array_values(array_filter($resolved['faqs'], 'is_array')) : [];

        return [
            'is_preview' => false,
            'service' => [
                'id' => $resolved['id'],
                'name' => $resolved['name'],
                'slug' => $resolved['slug'],
                'eyebrow' => $resolved['eyebrow'],
                'hero_heading' => $resolved['hero_heading'] ?: $resolved['name'],
                'hero_description' => $resolved['hero_description'] ?: $resolved['short_description'],
                'short_description' => $resolved['short_description'],
                'introduction' => $resolved['introduction'],
                'description_nodes' => $resolved['description_nodes'],
                'icon_key' => $resolved['icon_key'],
                'template_key' => $resolved['template_key'] ?: 'editorial-strategy',
                'canonical_path' => $resolved['canonical_path'],
                'media' => $resolved['media'],
            ],
            'breadcrumbs' => $breadcrumbs,
            'sections' => $sections,
            'industries' => $industries,
            'related_services' => $explicitRelated,
            'portfolio_projects' => $portfolio,
            'faqs' => $faqs,
            'contextual_cta' => $contextualCta,
            'seo' => $seo,
            'json_ld' => $this->buildServiceJsonLd($breadcrumbs, $seo, $resolved, $faqs),
        ];
    }

    /** @return array<string, mixed> */
    public function resolveServiceAdminPreview(Service $service, Admin $admin, ?ContentRevision $revision = null): array
    {
        $snapshot = $revision !== null && ($revision->snapshot['schema_version'] ?? 1) >= 2
            ? $revision->snapshot
            : $this->graph->captureSnapshot($service);
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];

        $name = (string) ($attrs['name'] ?? $service->name);
        $slug = (string) ($attrs['slug'] ?? $service->slug);
        $media = $this->projectAdminPreviewMediaList(is_array($snapshot['media_assignments'] ?? null) ? $snapshot['media_assignments'] : [], $admin);
        $sections = $this->projectAdminSections($snapshot, $admin, $slug, null);

        $industryIds = is_array($rels['industry_ids'] ?? null) ? $rels['industry_ids'] : $service->industries()->pluck('industries.id')->all();
        $relatedIds = is_array($rels['related_service_ids'] ?? null) ? $rels['related_service_ids'] : $service->relatedServices()->pluck('services.id')->all();
        $faqIds = is_array($rels['faq_ids'] ?? null) ? $rels['faq_ids'] : $service->faqAssignments()->pluck('faq_id')->all();

        $industries = $this->previewIndustriesByIds($industryIds, $admin);
        $relatedServices = $this->previewServicesByIds($relatedIds, $service->id, $admin);
        if ($relatedServices === []) {
            $relatedServices = array_slice(
                array_values(array_filter($this->catalogServicesForPreview($admin), static fn (array $item): bool => ($item['slug'] ?? '') !== $slug)),
                0,
                3,
            );
        }

        $portfolio = $this->enrichPortfolio(
            array_values(
                $service->portfolioProjects()->published()->ordered()->with(['publishedRevision', 'categories', 'client', 'services', 'mediaAssignments.mediaAsset.media'])
                    ->get()
                    ->map(fn (PortfolioProject $p): ?array => $this->contentResolver->resolvePortfolioProject($p->slug))
                    ->filter(static fn (?array $item): bool => $item !== null)
                    ->all(),
            ),
        );

        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Services', 'href' => '/services', 'available' => true],
            ['label' => $name, 'href' => '/services/'.$slug, 'available' => true],
        ];

        $seo = $this->defaultSeo($name.' | '.config()->string('app.name'), (string) ($attrs['short_description'] ?? $service->short_description ?? ''), '/services/'.$slug);

        return [
            'is_preview' => true,
            'service' => [
                'id' => $service->id,
                'name' => $name,
                'slug' => $slug,
                'eyebrow' => $attrs['eyebrow'] ?? $service->eyebrow,
                'hero_heading' => ($attrs['hero_heading'] ?? $service->hero_heading) ?: $name,
                'hero_description' => ($attrs['hero_description'] ?? $service->hero_description) ?: ($attrs['short_description'] ?? $service->short_description),
                'short_description' => $attrs['short_description'] ?? $service->short_description,
                'introduction' => $attrs['introduction'] ?? $service->introduction,
                'description_nodes' => $this->richText->toAst((string) ($attrs['description'] ?? $service->description ?? '')),
                'icon_key' => $attrs['icon_key'] ?? $service->icon_key,
                'template_key' => ($attrs['template_key'] ?? $service->template_key) ?: 'editorial-strategy',
                'canonical_path' => '/services/'.$slug,
                'media' => $media,
            ],
            'breadcrumbs' => $breadcrumbs,
            'sections' => $sections,
            'industries' => $industries,
            'related_services' => $relatedServices,
            'portfolio_projects' => $portfolio,
            'faqs' => $this->resolveAdminPreviewFaqs($faqIds),
            'contextual_cta' => $this->buildContextualEnquiryCta('Discuss Your '.$name.' Requirements', $slug, null, 'Enquiry: '.$name),
            'seo' => $seo,
            'json_ld' => [],
        ];
    }

    /** @return array<string, mixed> */
    public function resolveIndustriesIndexPublic(): array
    {
        $seo = $this->defaultSeo('Industries | '.config()->string('app.name'), 'Tailored creative, digital marketing and media production solutions across key industries.', '/industries');
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Industries', 'href' => '/industries', 'available' => true],
        ];

        try {
            $industries = $this->enrichIndustries($this->contentResolver->resolveIndustries());
            $services = $this->enrichServices($this->contentResolver->resolveServices());
            $portfolio = $this->enrichPortfolio($this->contentResolver->resolvePortfolioProjects());

            $page = Schema::hasTable('pages') ? $this->contentResolver->resolvePage('industries') : null;
            if ($page === null) {
                return [
                    'is_published' => false,
                    'has_hero' => false,
                    'page' => null,
                    'breadcrumbs' => $breadcrumbs,
                    'sections' => [],
                    'industries' => $industries,
                    'services' => $services,
                    'portfolio' => array_slice($portfolio, 0, 4),
                    'faqs' => [],
                    'contextual_cta' => $this->buildContextualEnquiryCta('Discuss Your Sector Goals'),
                    'seo' => $seo,
                    'json_ld' => [$this->buildBreadcrumbJsonLd($breadcrumbs)],
                ];
            }

            $rawSections = is_array($page['sections'] ?? null) ? array_values($page['sections']) : [];
            $sections = $this->finalizeSections(array_values(array_filter($rawSections, 'is_array')));
            /** @var list<array<string, mixed>> $faqs */
            $faqs = is_array($page['faqs'] ?? null) ? array_values(array_filter($page['faqs'], 'is_array')) : [];
            $resolvedSeo = is_array($page['seo'] ?? null) ? $page['seo'] : $seo;

            return [
                'is_published' => true,
                'has_hero' => $this->hasHeroSection($sections),
                'page' => [
                    'id' => $page['id'],
                    'title' => $page['title'],
                    'slug' => $page['slug'],
                    'published_at' => $page['published_at'] ?? null,
                ],
                'breadcrumbs' => $breadcrumbs,
                'sections' => $sections,
                'industries' => $industries,
                'services' => $services,
                'portfolio' => array_slice($portfolio, 0, 4),
                'faqs' => $faqs,
                'contextual_cta' => $this->buildContextualEnquiryCta('Discuss Your Industry Campaign'),
                'seo' => $resolvedSeo,
                'json_ld' => $this->buildCollectionJsonLd($breadcrumbs, $resolvedSeo, $industries, $faqs),
            ];
        } catch (Throwable) {
            return [
                'is_published' => false,
                'has_hero' => false,
                'page' => null,
                'breadcrumbs' => $breadcrumbs,
                'sections' => [],
                'industries' => [],
                'services' => [],
                'portfolio' => [],
                'faqs' => [],
                'contextual_cta' => $this->buildContextualEnquiryCta('Discuss Your Industry Campaign'),
                'seo' => $seo,
                'json_ld' => [$this->buildBreadcrumbJsonLd($breadcrumbs)],
            ];
        }
    }

    /** @return array<string, mixed> */
    public function resolveIndustriesIndexAdminPreview(Page $page, Admin $admin, ?ContentRevision $revision = null): array
    {
        $snapshot = $this->snapshotForPage($page, $revision);
        $sections = $this->projectAdminSections($snapshot, $admin);
        $industries = $this->catalogIndustriesForPreview($admin);
        $services = $this->catalogServicesForPreview($admin);
        $portfolio = $this->enrichPortfolio($this->contentResolver->resolvePortfolioProjects());
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];
        $faqIds = is_array($rels['faq_ids'] ?? null) ? $rels['faq_ids'] : $page->faqAssignments()->pluck('faq_id')->all();
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Industries', 'href' => '/industries', 'available' => true],
        ];
        $seo = $this->defaultSeo('Industries | '.config()->string('app.name'), 'Authorized preview of Industries overview.', '/industries');

        return [
            'is_published' => true,
            'has_hero' => $this->hasHeroSection($sections),
            'page' => [
                'id' => $page->id,
                'title' => (string) ($attrs['title'] ?? $page->title),
                'slug' => $page->slug,
                'published_at' => $page->published_at?->utc()->toIso8601String(),
            ],
            'breadcrumbs' => $breadcrumbs,
            'sections' => $sections,
            'industries' => $industries,
            'services' => $services,
            'portfolio' => array_slice($portfolio, 0, 4),
            'faqs' => $this->resolveAdminPreviewFaqs($faqIds),
            'contextual_cta' => $this->buildContextualEnquiryCta('Discuss Your Industry Campaign'),
            'seo' => $seo,
            'json_ld' => [],
        ];
    }

    /** @return array<string, mixed>|null */
    public function resolveIndustryShowPublic(string $slug): ?array
    {
        $resolved = $this->contentResolver->resolveIndustry($slug);
        if ($resolved === null) {
            return null;
        }

        $sections = $this->finalizeSections(array_values(array_filter(is_array($resolved['sections'] ?? null) ? $resolved['sections'] : [], 'is_array')), null, $slug);
        $services = $this->enrichServices(array_values(array_filter(is_array($resolved['services'] ?? null) ? $resolved['services'] : [], 'is_array')));
        $portfolio = $this->enrichPortfolio(array_values(array_filter(is_array($resolved['portfolio_projects'] ?? null) ? $resolved['portfolio_projects'] : [], 'is_array')));
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Industries', 'href' => '/industries', 'available' => Route::has('public.industries.index')],
            ['label' => (string) $resolved['name'], 'href' => '/industries/'.$slug, 'available' => true],
        ];
        $seo = is_array($resolved['seo'] ?? null) ? $resolved['seo'] : $this->defaultSeo($resolved['name'].' — Creative & Media Solutions | '.config()->string('app.name'), (string) ($resolved['short_description'] ?? ''), '/industries/'.$slug);
        $contextualCta = $this->buildContextualEnquiryCta(
            'Discuss a '.$resolved['name'].' Campaign',
            null,
            $slug,
            'Enquiry: '.$resolved['name'].' Industry',
        );

        $faqs = is_array($resolved['faqs'] ?? null) ? array_values(array_filter($resolved['faqs'], 'is_array')) : [];

        return [
            'is_preview' => false,
            'industry' => [
                'id' => $resolved['id'],
                'name' => $resolved['name'],
                'slug' => $resolved['slug'],
                'eyebrow' => $resolved['eyebrow'],
                'hero_heading' => $resolved['hero_heading'] ?: $resolved['name'],
                'hero_description' => $resolved['hero_description'] ?: $resolved['short_description'],
                'short_description' => $resolved['short_description'],
                'introduction' => $resolved['introduction'],
                'description_nodes' => $resolved['description_nodes'],
                'icon_key' => $resolved['icon_key'],
                'template_key' => $resolved['template_key'] ?: 'sector-editorial',
                'canonical_path' => $resolved['canonical_path'],
                'media' => $resolved['media'],
            ],
            'breadcrumbs' => $breadcrumbs,
            'sections' => $sections,
            'services' => $services,
            'portfolio_projects' => $portfolio,
            'faqs' => $faqs,
            'contextual_cta' => $contextualCta,
            'service_enquiry_links' => $this->buildCombinedEnquiryLinks($services, $slug),
            'seo' => $seo,
            'json_ld' => $this->buildIndustryJsonLd($breadcrumbs, $seo, $resolved, $faqs),
        ];
    }

    /** @return array<string, mixed> */
    public function resolveIndustryAdminPreview(Industry $industry, Admin $admin, ?ContentRevision $revision = null): array
    {
        $snapshot = $revision !== null && ($revision->snapshot['schema_version'] ?? 1) >= 2
            ? $revision->snapshot
            : $this->graph->captureSnapshot($industry);
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];

        $name = (string) ($attrs['name'] ?? $industry->name);
        $slug = (string) ($attrs['slug'] ?? $industry->slug);
        $media = $this->projectAdminPreviewMediaList(is_array($snapshot['media_assignments'] ?? null) ? $snapshot['media_assignments'] : [], $admin);
        $sections = $this->projectAdminSections($snapshot, $admin, null, $slug);

        $serviceIds = is_array($rels['service_ids'] ?? null) ? $rels['service_ids'] : $industry->services()->pluck('services.id')->all();
        $faqIds = is_array($rels['faq_ids'] ?? null) ? $rels['faq_ids'] : $industry->faqAssignments()->pluck('faq_id')->all();
        $services = $this->previewServicesByIds($serviceIds, null, $admin);

        $portfolio = $this->enrichPortfolio(
            array_values(
                $industry->portfolioProjects()->published()->ordered()->with(['publishedRevision', 'categories', 'client', 'services', 'mediaAssignments.mediaAsset.media'])
                    ->get()
                    ->map(fn (PortfolioProject $p): ?array => $this->contentResolver->resolvePortfolioProject($p->slug))
                    ->filter(static fn (?array $item): bool => $item !== null)
                    ->all(),
            ),
        );

        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Industries', 'href' => '/industries', 'available' => true],
            ['label' => $name, 'href' => '/industries/'.$slug, 'available' => true],
        ];

        $seo = $this->defaultSeo($name.' — Creative & Media Solutions | '.config()->string('app.name'), (string) ($attrs['short_description'] ?? $industry->short_description ?? ''), '/industries/'.$slug);

        return [
            'is_preview' => true,
            'industry' => [
                'id' => $industry->id,
                'name' => $name,
                'slug' => $slug,
                'eyebrow' => $attrs['eyebrow'] ?? $industry->eyebrow,
                'hero_heading' => ($attrs['hero_heading'] ?? $industry->hero_heading) ?: $name,
                'hero_description' => ($attrs['hero_description'] ?? $industry->hero_description) ?: ($attrs['short_description'] ?? $industry->short_description),
                'short_description' => $attrs['short_description'] ?? $industry->short_description,
                'introduction' => $attrs['introduction'] ?? $industry->introduction,
                'description_nodes' => $this->richText->toAst((string) ($attrs['description'] ?? $industry->description ?? '')),
                'icon_key' => $attrs['icon_key'] ?? $industry->icon_key,
                'template_key' => ($attrs['template_key'] ?? $industry->template_key) ?: 'sector-editorial',
                'canonical_path' => '/industries/'.$slug,
                'media' => $media,
            ],
            'breadcrumbs' => $breadcrumbs,
            'sections' => $sections,
            'services' => $services,
            'portfolio_projects' => $portfolio,
            'faqs' => $this->resolveAdminPreviewFaqs($faqIds),
            'contextual_cta' => $this->buildContextualEnquiryCta('Discuss a '.$name.' Campaign', null, $slug, 'Enquiry: '.$name.' Industry'),
            'service_enquiry_links' => $this->buildCombinedEnquiryLinks($services, $slug),
            'seo' => $seo,
            'json_ld' => [],
        ];
    }

    /**
     * Builds a safe contextual enquiry destination URL (`/contact?service=...&industry=...`)
     * with automatic `mailto:` fallback until Phase 09O activates the Contact route.
     *
     * @return array<string, mixed>
     */
    public function buildContextualEnquiryCta(
        string $label,
        ?string $serviceSlug = null,
        ?string $industrySlug = null,
        ?string $subject = null,
    ): array {
        $params = [];
        if ($serviceSlug !== null && preg_match('/^[a-z0-9-]+$/', $serviceSlug) === 1) {
            $params['service'] = $serviceSlug;
        }
        if ($industrySlug !== null && preg_match('/^[a-z0-9-]+$/', $industrySlug) === 1) {
            $params['industry'] = $industrySlug;
        }

        $intendedHref = '/contact'.($params !== [] ? '?'.http_build_query($params) : '');
        $contactReady = Route::has('public.contact.show');

        if ($contactReady) {
            return [
                'label' => $label,
                'href' => $intendedHref,
                'intended_href' => $intendedHref,
                'target' => '_self',
                'rel' => null,
                'is_external' => false,
                'available' => true,
            ];
        }

        $mailSubject = $subject ?? 'Project Enquiry — Visual Vibe Media';

        return [
            'label' => $label,
            'href' => 'mailto:'.config()->string('site.email').'?subject='.rawurlencode($mailSubject),
            'intended_href' => $intendedHref,
            'target' => '_self',
            'rel' => null,
            'is_external' => true,
            'available' => true,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $services
     * @return array<string, array<string, mixed>>
     */
    private function buildCombinedEnquiryLinks(array $services, string $industrySlug): array
    {
        $links = [];
        foreach ($services as $svc) {
            $svcSlug = (string) ($svc['slug'] ?? '');
            $svcName = (string) ($svc['name'] ?? '');
            if ($svcSlug !== '') {
                $links[$svcSlug] = $this->buildContextualEnquiryCta(
                    'Enquire for '.$svcName,
                    $svcSlug,
                    $industrySlug,
                    'Enquiry: '.$svcName.' for '.$industrySlug,
                );
            }
        }

        return $links;
    }

    /** @return array<string, mixed> */
    private function snapshotForPage(Page $page, ?ContentRevision $revision): array
    {
        return $revision !== null && ($revision->snapshot['schema_version'] ?? 1) >= 2
            ? $revision->snapshot
            : $this->graph->captureSnapshot($page);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return list<array<string, mixed>>
     */
    private function projectAdminSections(array $snapshot, Admin $admin, ?string $serviceSlug = null, ?string $industrySlug = null): array
    {
        $rawSections = is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : [];
        $projected = [];

        foreach ($rawSections as $section) {
            if (! is_array($section) || ! ($section['is_enabled'] ?? true)) {
                continue;
            }

            $items = [];
            foreach (is_array($section['items'] ?? null) ? $section['items'] : [] as $item) {
                if (! is_array($item) || ! ($item['is_enabled'] ?? true)) {
                    continue;
                }

                $cta = $this->contentResolver->resolveCta(
                    is_string($item['link_label'] ?? null) ? $item['link_label'] : null,
                    is_string($item['link_url'] ?? null) ? $item['link_url'] : null,
                );
                if ($cta !== null) {
                    $cta = $this->applyPhasedCtaAvailability($cta, $serviceSlug, $industrySlug);
                }

                $items[] = [
                    'item_type' => (string) ($item['item_type'] ?? 'text'),
                    'title' => $item['title'] ?? null,
                    'subtitle' => $item['subtitle'] ?? null,
                    'description' => $item['description'] ?? null,
                    'body_nodes' => $this->richText->toAst(is_string($item['body'] ?? null) ? $item['body'] : null),
                    'icon_key' => $item['icon_key'] ?? null,
                    'cta' => $cta,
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

            $blocks = [];
            if (is_array($section['reusable_block_ids'] ?? null) && $section['reusable_block_ids'] !== []) {
                $blocks = ReusableBlock::query()
                    ->whereKey($section['reusable_block_ids'])
                    ->get()
                    ->map(fn (ReusableBlock $b): array => [
                        'block_key' => $b->block_key,
                        'block_type' => $b->block_type->value,
                        'heading' => $b->heading,
                        'body_nodes' => $this->richText->toAst((string) ($b->body ?? '')),
                        'content' => $b->content,
                    ])
                    ->values()
                    ->all();
            }

            $projected[] = [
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
                'reusable_blocks' => $blocks,
                'media' => $this->projectAdminPreviewMediaList(
                    is_array($section['media_assignments'] ?? null) ? $section['media_assignments'] : [],
                    $admin,
                ),
            ];
        }

        return $projected;
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private function finalizeSections(array $sections, ?string $serviceSlug = null, ?string $industrySlug = null): array
    {
        foreach ($sections as &$section) {
            if (! is_array($section['items'] ?? null)) {
                continue;
            }

            foreach ($section['items'] as &$item) {
                if (! is_array($item)) {
                    continue;
                }
                if (is_array($item['cta'] ?? null)) {
                    $item['cta'] = $this->applyPhasedCtaAvailability($item['cta'], $serviceSlug, $industrySlug);
                }
                if (is_array($item['config']['secondary_cta'] ?? null)) {
                    $item['config']['secondary_cta'] = $this->applyPhasedCtaAvailability($item['config']['secondary_cta'], $serviceSlug, $industrySlug);
                }
            }
            unset($item);
        }
        unset($section);

        return $sections;
    }

    /**
     * @param  array<string, mixed>  $cta
     * @return array<string, mixed>
     */
    private function applyPhasedCtaAvailability(array $cta, ?string $serviceSlug, ?string $industrySlug): array
    {
        $href = (string) ($cta['href'] ?? '');
        $path = '/'.ltrim(explode('?', explode('#', $href)[0])[0], '/');
        if ($path === '//') {
            $path = '/';
        }

        if ($path === '/contact') {
            return $this->buildContextualEnquiryCta(
                (string) ($cta['label'] ?? 'Contact Us'),
                $serviceSlug,
                $industrySlug,
                is_string($cta['label'] ?? null) ? $cta['label'].' — Visual Vibe Media' : null,
            );
        }

        $routeMap = [
            '/' => 'public.home',
            '/about' => 'public.about',
            '/services' => 'public.services.index',
            '/industries' => 'public.industries.index',
            '/film-promotions' => 'public.film-promotions',
            '/portfolio' => 'public.portfolio.index',
        ];

        if (isset($routeMap[$path])) {
            $cta['available'] = Route::has($routeMap[$path]);

            return $cta;
        }

        if (str_starts_with($path, '/services/')) {
            $cta['available'] = Route::has('public.services.show');

            return $cta;
        }

        if (str_starts_with($path, '/industries/')) {
            $cta['available'] = Route::has('public.industries.show');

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
            $isDedicated = ($service['destination_type'] ?? 'detail') === ServiceDestination::DedicatedPage->value;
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

    /** @return list<array<string, mixed>> */
    private function catalogServicesForPreview(Admin $admin): array
    {
        $published = $this->contentResolver->resolveServices();
        if ($published !== []) {
            return $this->enrichServices($published);
        }

        return array_values(Service::query()->ordered()->with(['mediaAssignments.mediaAsset.media'])->get()->map(
            fn (Service $service): array => $this->projectPreviewServiceSummary($service, $admin),
        )->all());
    }

    /** @return list<array<string, mixed>> */
    private function catalogIndustriesForPreview(Admin $admin): array
    {
        $published = $this->contentResolver->resolveIndustries();
        if ($published !== []) {
            return $this->enrichIndustries($published);
        }

        return array_values(Industry::query()->ordered()->with(['mediaAssignments.mediaAsset.media'])->get()->map(
            fn (Industry $industry): array => $this->projectPreviewIndustrySummary($industry, $admin),
        )->all());
    }

    /**
     * @param  array<mixed>  $ids
     * @return list<array<string, mixed>>
     */
    private function previewServicesByIds(array $ids, ?int $excludeId, Admin $admin): array
    {
        $cleanIds = array_values(array_filter(array_unique(array_map('intval', $ids)), static fn (int $id): bool => $excludeId === null || $id !== $excludeId));
        if ($cleanIds === []) {
            return [];
        }

        $models = Service::query()->whereKey($cleanIds)->with(['mediaAssignments.mediaAsset.media'])->get()->keyBy('id');

        $out = [];
        foreach ($cleanIds as $id) {
            $item = $models->get($id);
            if ($item instanceof Service) {
                $out[] = $this->projectPreviewServiceSummary($item, $admin);
            }
        }

        return $out;
    }

    /**
     * @param  array<mixed>  $ids
     * @return list<array<string, mixed>>
     */
    private function previewIndustriesByIds(array $ids, Admin $admin): array
    {
        $cleanIds = array_values(array_unique(array_map('intval', $ids)));
        if ($cleanIds === []) {
            return [];
        }

        $models = Industry::query()->whereKey($cleanIds)->with(['mediaAssignments.mediaAsset.media'])->get()->keyBy('id');

        $out = [];
        foreach ($cleanIds as $id) {
            $item = $models->get($id);
            if ($item instanceof Industry) {
                $out[] = $this->projectPreviewIndustrySummary($item, $admin);
            }
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function projectPreviewServiceSummary(Service $service, Admin $admin): array
    {
        $href = $service->destination_type === ServiceDestination::DedicatedPage
            ? ($service->destination_url ?? '/film-promotions')
            : '/services/'.$service->slug;
        $cardAssignment = $service->mediaAssignments->firstWhere('collection_key.value', 'card')
            ?? $service->mediaAssignments->first();
        $cardMedia = ($cardAssignment !== null && $cardAssignment->mediaAsset !== null && $this->media->canAdminAccessAsset($admin, $cardAssignment->mediaAsset))
            ? $this->contentResolver->resolveAdminPreviewMediaDescriptor($cardAssignment->mediaAsset, $cardAssignment->alt_text_override, $cardAssignment->caption_override)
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
            'available' => $service->destination_type === ServiceDestination::DedicatedPage ? Route::has('public.film-promotions') : true,
            'card_media' => $cardMedia,
        ];
    }

    /** @return array<string, mixed> */
    private function projectPreviewIndustrySummary(Industry $industry, Admin $admin): array
    {
        $cardAssignment = $industry->mediaAssignments->firstWhere('collection_key.value', 'card')
            ?? $industry->mediaAssignments->first();
        $cardMedia = ($cardAssignment !== null && $cardAssignment->mediaAsset !== null && $this->media->canAdminAccessAsset($admin, $cardAssignment->mediaAsset))
            ? $this->contentResolver->resolveAdminPreviewMediaDescriptor($cardAssignment->mediaAsset, $cardAssignment->alt_text_override, $cardAssignment->caption_override)
            : null;

        return [
            'id' => $industry->id,
            'name' => $industry->name,
            'slug' => $industry->slug,
            'short_description' => $industry->short_description,
            'icon_key' => $industry->icon_key,
            'href' => '/industries/'.$industry->slug,
            'is_featured' => $industry->is_featured,
            'available' => true,
            'card_media' => $cardMedia,
        ];
    }

    /**
     * @param  array<mixed>  $faqIds
     * @return list<array<string, mixed>>
     */
    private function resolveAdminPreviewFaqs(array $faqIds): array
    {
        $cleanIds = array_values(array_unique(array_map('intval', $faqIds)));
        if ($cleanIds === []) {
            return [];
        }

        return array_values(Faq::query()->whereKey($cleanIds)->ordered()->get()->map(fn (Faq $faq): array => [
            'id' => $faq->id,
            'question' => $faq->question,
            'answer_nodes' => $this->richText->toAst($faq->answer),
        ])->all());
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

    /**
     * @param  array<string, mixed>  $seo
     * @param  list<array{label: string, href: string, available: bool}>  $breadcrumbs
     * @return array<string, mixed>
     */
    private function emptyPagePayload(array $seo, array $breadcrumbs): array
    {
        return [
            'is_published' => false,
            'has_hero' => false,
            'page' => null,
            'breadcrumbs' => $breadcrumbs,
            'sections' => [],
            'services' => [],
            'clients' => [],
            'partners' => [],
            'testimonials' => [],
            'contextual_cta' => $this->buildContextualEnquiryCta('Start a Project'),
            'seo' => $seo,
            'json_ld' => [$this->buildBreadcrumbJsonLd($breadcrumbs)],
        ];
    }

    /** @return array<string, mixed> */
    private function defaultSeo(string $title, string $description, string $path): array
    {
        $base = rtrim(config()->string('site.canonical_url'), '/');

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $base.$path,
            'og_title' => $title,
            'og_description' => $description,
            'og_image' => null,
            'robots_index' => false,
            'robots_follow' => false,
        ];
    }

    /**
     * @param  list<array{label: string, href: string, available: bool}>  $breadcrumbs
     * @return array<string, mixed>
     */
    private function buildBreadcrumbJsonLd(array $breadcrumbs): array
    {
        $base = rtrim(config()->string('site.canonical_url'), '/');
        $items = [];
        foreach ($breadcrumbs as $idx => $crumb) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'name' => $crumb['label'],
                'item' => $crumb['href'] === '/' ? $base.'/' : $base.$crumb['href'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }

    /**
     * @param  list<array{label: string, href: string, available: bool}>  $breadcrumbs
     * @param  array<string, mixed>  $seo
     * @return list<array<string, mixed>>
     */
    private function buildAboutJsonLd(array $breadcrumbs, array $seo): array
    {
        $base = rtrim(config()->string('site.canonical_url'), '/');
        $about = [
            '@context' => 'https://schema.org',
            '@type' => 'AboutPage',
            'name' => (string) ($seo['title'] ?? 'About Us'),
            'description' => (string) ($seo['description'] ?? ''),
            'url' => (string) ($seo['canonical'] ?? $base.'/about'),
            'mainEntity' => ['@id' => $base.'/#organization'],
        ];

        $imageUrl = $this->seoImageAbsoluteUrl($seo, $base);
        if ($imageUrl !== null) {
            $about['primaryImageOfPage'] = $imageUrl;
        }

        return [
            $this->buildBreadcrumbJsonLd($breadcrumbs),
            $about,
        ];
    }

    /**
     * @param  list<array{label: string, href: string, available: bool}>  $breadcrumbs
     * @param  array<string, mixed>  $seo
     * @param  list<array<string, mixed>>  $items
     * @param  list<array<string, mixed>>  $faqs
     * @return list<array<string, mixed>>
     */
    private function buildCollectionJsonLd(array $breadcrumbs, array $seo, array $items, array $faqs): array
    {
        $base = rtrim(config()->string('site.canonical_url'), '/');
        $collection = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => (string) ($seo['title'] ?? ''),
            'description' => (string) ($seo['description'] ?? ''),
            'url' => (string) ($seo['canonical'] ?? ''),
            'publisher' => ['@id' => $base.'/#organization'],
        ];

        $imageUrl = $this->seoImageAbsoluteUrl($seo, $base);
        if ($imageUrl !== null) {
            $collection['primaryImageOfPage'] = $imageUrl;
        }

        $schemas = [
            $this->buildBreadcrumbJsonLd($breadcrumbs),
            $collection,
        ];

        $listItems = [];
        foreach ($items as $idx => $entry) {
            $name = is_string($entry['name'] ?? null) ? trim($entry['name']) : '';
            $href = is_string($entry['href'] ?? null) ? trim($entry['href']) : '';
            if ($name === '' || $href === '') {
                continue;
            }
            $listItems[] = [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'name' => $name,
                'url' => str_starts_with($href, '/') ? $base.$href : $href,
            ];
        }
        if ($listItems !== []) {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'ItemList',
                'itemListElement' => $listItems,
            ];
        }

        $faqSchema = $this->buildFaqPageJsonLd($faqs);
        if ($faqSchema !== null) {
            $schemas[] = $faqSchema;
        }

        return $schemas;
    }

    /**
     * @param  list<array{label: string, href: string, available: bool}>  $breadcrumbs
     * @param  array<string, mixed>  $seo
     * @param  array<string, mixed>  $resolved
     * @param  list<array<string, mixed>>  $faqs
     * @return list<array<string, mixed>>
     */
    private function buildServiceJsonLd(array $breadcrumbs, array $seo, array $resolved, array $faqs): array
    {
        $base = rtrim(config()->string('site.canonical_url'), '/');
        $service = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => (string) $resolved['name'],
            'serviceType' => (string) $resolved['name'],
            'description' => (string) ($seo['description'] ?? $resolved['short_description'] ?? ''),
            'url' => (string) ($seo['canonical'] ?? ''),
            'areaServed' => 'IN',
            'provider' => [
                '@type' => 'Organization',
                '@id' => $base.'/#organization',
                'name' => config()->string('app.name'),
                'url' => $base.'/',
            ],
        ];

        $imageUrl = $this->seoImageAbsoluteUrl($seo, $base);
        if ($imageUrl !== null) {
            $service['image'] = $imageUrl;
        }

        $schemas = [
            $this->buildBreadcrumbJsonLd($breadcrumbs),
            $service,
        ];

        $faqSchema = $this->buildFaqPageJsonLd($faqs);
        if ($faqSchema !== null) {
            $schemas[] = $faqSchema;
        }

        return $schemas;
    }

    /**
     * @param  list<array{label: string, href: string, available: bool}>  $breadcrumbs
     * @param  array<string, mixed>  $seo
     * @param  array<string, mixed>  $resolved
     * @param  list<array<string, mixed>>  $faqs
     * @return list<array<string, mixed>>
     */
    private function buildIndustryJsonLd(array $breadcrumbs, array $seo, array $resolved, array $faqs): array
    {
        $base = rtrim(config()->string('site.canonical_url'), '/');
        $webPage = [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => (string) $resolved['name'],
            'description' => (string) ($seo['description'] ?? $resolved['short_description'] ?? ''),
            'url' => (string) ($seo['canonical'] ?? ''),
            'about' => [
                '@type' => 'Thing',
                'name' => (string) $resolved['name'],
            ],
            'publisher' => ['@id' => $base.'/#organization'],
        ];

        $imageUrl = $this->seoImageAbsoluteUrl($seo, $base);
        if ($imageUrl !== null) {
            $webPage['primaryImageOfPage'] = $imageUrl;
        }

        $schemas = [
            $this->buildBreadcrumbJsonLd($breadcrumbs),
            $webPage,
        ];

        $faqSchema = $this->buildFaqPageJsonLd($faqs);
        if ($faqSchema !== null) {
            $schemas[] = $faqSchema;
        }

        return $schemas;
    }

    /**
     * @param  list<array<string, mixed>>  $faqs
     * @return array<string, mixed>|null
     */
    private function buildFaqPageJsonLd(array $faqs): ?array
    {
        $entities = [];
        foreach ($faqs as $faq) {
            $question = is_string($faq['question'] ?? null) ? trim($faq['question']) : '';
            $answer = $this->extractPlainAstText(is_array($faq['answer_nodes'] ?? null) ? $faq['answer_nodes'] : []);
            if ($question !== '' && $answer !== '') {
                $entities[] = [
                    '@type' => 'Question',
                    'name' => $question,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $answer,
                    ],
                ];
            }
        }

        if ($entities === []) {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $entities,
        ];
    }

    /** @param array<mixed> $nodes */
    private function extractPlainAstText(array $nodes): string
    {
        $chunks = [];
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }
            if (is_string($node['text'] ?? null)) {
                $chunks[] = $node['text'];
            }
            if (is_array($node['children'] ?? null)) {
                $chunks[] = $this->extractPlainAstText($node['children']);
            }
        }

        return trim(preg_replace('/\s+/', ' ', implode(' ', array_filter($chunks))) ?? '');
    }

    /** @param array<string, mixed> $seo */
    private function seoImageAbsoluteUrl(array $seo, string $base): ?string
    {
        $src = is_array($seo['og_image'] ?? null) ? ($seo['og_image']['src'] ?? null) : null;
        if (! is_string($src) || trim($src) === '') {
            return null;
        }

        return str_starts_with($src, '/') ? $base.$src : $src;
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
}
