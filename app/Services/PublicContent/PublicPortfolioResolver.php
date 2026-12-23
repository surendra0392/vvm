<?php

namespace App\Services\PublicContent;

use App\Enums\Confidentiality;
use App\Enums\PublicationStatus;
use App\Enums\SectionType;
use App\Enums\ServiceDestination;
use App\Models\Admin;
use App\Models\CaseStudy;
use App\Models\ContentRevision;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PortfolioCategory;
use App\Models\PortfolioProject;
use App\Models\ProjectMetric;
use App\Models\ReusableBlock;
use App\Models\Service;
use App\Services\Editorial\ContentGraphService;
use App\Services\Media\MediaService;
use App\Services\RichText\RichTextSanitizer;
use App\Support\SafeDestination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Authoritative Our Work / Portfolio data assembler for public routes
 * (`GET /portfolio`, `GET /portfolio/{slug}`) and authorized Admin Previews
 * (`/admin/pages/{page}/preview`, `/admin/portfolio/{project}/preview`).
 */
final class PublicPortfolioResolver
{
    private const DEFAULT_PER_PAGE = 9;

    public function __construct(
        private readonly PublicContentResolver $contentResolver,
        private readonly ContentGraphService $graph,
        private readonly MediaService $media,
        private readonly RichTextSanitizer $richText,
    ) {}

    /** @return array<string, mixed> */
    public function resolveIndexPublic(Request $request): array
    {
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Our Work', 'href' => '/portfolio', 'available' => true],
        ];
        $defaultSeo = $this->defaultSeo(
            'Our Work — Portfolio & Case Studies | '.config()->string('app.name'),
            'Explore selected creative projects, digital marketing campaigns, branding, media production and entertainment promotions by Visual Vibe Media.',
            '/portfolio',
        );

        $filters = $this->extractFilters($request);
        $hasActiveFilters = $filters['category'] !== '' || $filters['service'] !== '' || $filters['industry'] !== '' || $filters['q'] !== '';

        try {
            if (! Schema::hasTable('portfolio_projects')) {
                return $this->emptyIndexPayload($defaultSeo, $breadcrumbs, $filters);
            }

            $page = Schema::hasTable('pages') ? $this->contentResolver->resolvePage('portfolio') : null;
            $isPublished = $page !== null;
            $sections = $isPublished && is_array($page['sections'] ?? null)
                ? $this->finalizeSections(array_values(array_filter($page['sections'], 'is_array')))
                : [];

            $perPage = $this->resolvePerPage($sections);
            $totalPublic = PortfolioProject::query()->published()->count();

            $query = PortfolioProject::query()
                ->published()
                ->ordered()
                ->orderByDesc('id')
                ->with(['publishedRevision', 'categories', 'client', 'services', 'caseStudy', 'mediaAssignments.mediaAsset.media']);

            if ($filters['category'] !== '') {
                if (! $this->isValidSlug($filters['category'])) {
                    $query->whereRaw('1 = 0');
                } else {
                    $slug = $filters['category'];
                    $query->whereHas('categories', fn (Builder $c) => $c->where('is_active', true)->where('slug', $slug));
                }
            }

            if ($filters['service'] !== '') {
                if (! $this->isValidSlug($filters['service'])) {
                    $query->whereRaw('1 = 0');
                } else {
                    $slug = $filters['service'];
                    $query->whereHas('services', fn (Builder $s) => $s->published()->where('slug', $slug));
                }
            }

            if ($filters['industry'] !== '') {
                if (! $this->isValidSlug($filters['industry'])) {
                    $query->whereRaw('1 = 0');
                } else {
                    $slug = $filters['industry'];
                    $query->whereHas('industries', fn (Builder $i) => $i->published()->where('slug', $slug));
                }
            }

            if ($filters['q'] !== '') {
                $like = '%'.addcslashes($filters['q'], '\\%_').'%';
                $query->where(function (Builder $q) use ($like): void {
                    $q->where('title', 'like', $like)
                        ->orWhere('short_description', 'like', $like);
                });
            }

            $paginator = $query->paginate($perPage)->withQueryString();
            $projects = $this->enrichPortfolio(array_values(array_map(
                fn (PortfolioProject $p): array => $this->contentResolver->resolvePortfolioProjectSummary($p),
                $paginator->items(),
            )));

            $showUnfilteredShowcase = ! $hasActiveFilters && $paginator->currentPage() === 1;
            $featuredProjects = $showUnfilteredShowcase
                ? $this->resolveFeaturedProjects()
                : [];
            $featuredIds = array_map(static fn (array $p): int => (int) ($p['id'] ?? 0), $featuredProjects);
            $featuredCaseStudies = $showUnfilteredShowcase
                ? $this->resolveFeaturedCaseStudies($featuredIds)
                : [];

            $socialProof = $this->contentResolver->resolveSocialProof();
            $seo = ($isPublished && is_array($page['seo'] ?? null)) ? $page['seo'] : $defaultSeo;
            $baseUrl = rtrim(config()->string('site.canonical_url'), '/');
            if ($hasActiveFilters) {
                $seo['robots_index'] = false;
                $seo['robots_follow'] = true;
                $seo['canonical'] = $baseUrl.'/portfolio';
            } elseif ($paginator->currentPage() > 1) {
                $seo['robots_index'] = false;
                $seo['robots_follow'] = true;
                $seo['canonical'] = $baseUrl.'/portfolio?page='.$paginator->currentPage();
            }

            return [
                'is_published' => $isPublished,
                'has_hero' => $this->hasHeroSection($sections),
                'page' => $isPublished ? [
                    'id' => $page['id'],
                    'title' => $page['title'],
                    'slug' => $page['slug'],
                    'published_at' => $page['published_at'] ?? null,
                ] : null,
                'breadcrumbs' => $breadcrumbs,
                'sections' => $sections,
                'filters' => $filters,
                'has_active_filters' => $hasActiveFilters,
                'filter_options' => $this->buildPublicFilterOptions(),
                'total_public_projects' => $totalPublic,
                'featured_projects' => $featuredProjects,
                'featured_case_studies' => $featuredCaseStudies,
                'projects' => $projects,
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem(),
                    'to' => $paginator->lastItem(),
                    'prev_page_url' => $this->toRelativePaginationUrl($paginator->previousPageUrl()),
                    'next_page_url' => $this->toRelativePaginationUrl($paginator->nextPageUrl()),
                    'links' => $this->buildPaginationLinks($paginator->linkCollection()->all()),
                ],
                'showreel' => $this->resolveShowreelFromSections($sections),
                'clients' => $socialProof['clients'],
                'partners' => $socialProof['partners'],
                'contextual_cta' => $this->buildContextualEnquiryCta('Start a Project'),
                'seo' => $seo,
                'json_ld' => $this->buildIndexJsonLd($breadcrumbs, $seo, $projects),
            ];
        } catch (Throwable) {
            return $this->emptyIndexPayload($defaultSeo, $breadcrumbs, $filters);
        }
    }

    /** @return array<string, mixed>|null */
    public function resolveShowPublic(string $slug): ?array
    {
        $resolved = $this->contentResolver->resolvePortfolioProject($slug);
        if ($resolved === null) {
            return null;
        }

        $title = (string) $resolved['title'];
        $shortDesc = is_string($resolved['short_description'] ?? null) ? $resolved['short_description'] : '';
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Our Work', 'href' => '/portfolio', 'available' => Route::has('public.portfolio.index')],
            ['label' => $title, 'href' => '/portfolio/'.$slug, 'available' => true],
        ];

        /** @var array<string, list<array<string, mixed>>> $media */
        $media = is_array($resolved['media'] ?? null) ? $resolved['media'] : [];
        /** @var array<string, mixed>|null $caseStudy */
        $caseStudy = is_array($resolved['case_study'] ?? null) ? $resolved['case_study'] : null;

        $gallery = $this->collectProjectGallery($media, $caseStudy);
        $videos = $this->collectProjectVideos($media, $caseStudy, $title);
        $deliverables = $this->collectCaseStudyDeliverables($caseStudy);

        $heroMedia = $media['hero'][0] ?? $media['featured'][0] ?? $media['card'][0] ?? null;
        $heroVariant = $this->determineHeroVariant($heroMedia);

        $services = $this->enrichServices(array_values(array_filter(is_array($resolved['services'] ?? null) ? $resolved['services'] : [], 'is_array')));
        $industries = $this->enrichIndustries(array_values(array_filter(is_array($resolved['industries'] ?? null) ? $resolved['industries'] : [], 'is_array')));

        $firstServiceSlug = $this->firstStandardServiceSlug($services);
        $firstIndustrySlug = is_string($industries[0]['slug'] ?? null) ? $industries[0]['slug'] : null;
        $contextualCta = $this->buildContextualEnquiryCta(
            'Discuss a Similar Project',
            $slug,
            $firstServiceSlug,
            $firstIndustrySlug,
            'Project Enquiry: '.$title,
        );

        $seo = is_array($resolved['seo'] ?? null)
            ? $resolved['seo']
            : $this->defaultSeo($title.' | Our Work | '.config()->string('app.name'), $shortDesc, '/portfolio/'.$slug);

        // Normalize project detail meta title format unless admin set custom meta_title.
        if (str_ends_with((string) ($seo['title'] ?? ''), ' — '.config()->string('app.name'))) {
            $seo['title'] = $title.' | Our Work | '.config()->string('app.name');
        }

        $categoryNames = array_values(array_map(
            static fn (array $c): string => (string) $c['name'],
            array_filter(is_array($resolved['categories'] ?? null) ? $resolved['categories'] : [], 'is_array'),
        ));

        $neighbors = $this->resolveNeighborProjects((int) $resolved['id']);
        $relatedProjects = $this->resolveRelatedProjects((int) $resolved['id'], $resolved['categories'] ?? [], $services, $industries);

        return [
            'is_preview' => false,
            'has_hero' => $heroMedia !== null && $heroVariant === 'cinematic',
            'hero_variant' => $heroVariant,
            'project' => [
                'id' => $resolved['id'],
                'title' => $title,
                'slug' => $resolved['slug'],
                'project_type' => $resolved['project_type'],
                'short_description' => $resolved['short_description'],
                'overview_nodes' => $resolved['overview_nodes'],
                'client_name' => $resolved['client_name'],
                'client' => $resolved['client'] ?? null,
                'location' => $resolved['location'],
                'project_date' => $resolved['project_date'],
                'started_at' => $resolved['started_at'] ?? null,
                'completed_at' => $resolved['completed_at'] ?? null,
                'year' => $resolved['year'] ?? null,
                'external_project_url' => $resolved['external_project_url'],
                'is_featured' => $resolved['is_featured'],
                'canonical_path' => $resolved['canonical_path'],
                'categories' => $resolved['categories'],
                'media' => $media,
                'hero_media' => $heroMedia,
            ],
            'information' => [
                'client_name' => $resolved['client_name'],
                'client' => $resolved['client'] ?? null,
                'industries' => array_map(static fn (array $i): string => (string) $i['name'], $industries),
                'services' => array_map(static fn (array $s): string => (string) $s['name'], $services),
                'categories' => $categoryNames,
                'year' => $resolved['year'] ?? null,
                'duration' => $this->formatDuration($resolved['started_at'] ?? null, $resolved['completed_at'] ?? null),
                'location' => $resolved['location'],
                'project_type' => $resolved['project_type'],
                'external_project_url' => $resolved['external_project_url'],
            ],
            'case_study' => $caseStudy,
            'deliverables' => $deliverables,
            'gallery' => $gallery,
            'videos' => $videos,
            'metrics' => is_array($resolved['metrics'] ?? null) ? $resolved['metrics'] : [],
            'testimonials' => is_array($resolved['testimonials'] ?? null) ? $resolved['testimonials'] : [],
            'film_campaigns' => is_array($resolved['film_campaigns'] ?? null) ? $resolved['film_campaigns'] : [],
            'related_services' => $services,
            'related_industries' => $industries,
            'related_projects' => $relatedProjects,
            'previous_project' => $neighbors['previous'],
            'next_project' => $neighbors['next'],
            'breadcrumbs' => $breadcrumbs,
            'contextual_cta' => $contextualCta,
            'seo' => $seo,
            'json_ld' => $this->buildShowJsonLd($breadcrumbs, $seo, $resolved, $videos),
        ];
    }

    /** @return array<string, mixed> */
    public function resolveIndexAdminPreview(Page $page, Admin $admin, ?ContentRevision $revision = null): array
    {
        $snapshot = $revision !== null && ($revision->snapshot['schema_version'] ?? 1) >= 2
            ? $revision->snapshot
            : $this->graph->captureSnapshot($page);
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $sections = $this->projectAdminSections($snapshot, $admin);
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Our Work', 'href' => '/portfolio', 'available' => true],
        ];
        $seo = $this->defaultSeo(
            'Our Work — Portfolio & Case Studies | '.config()->string('app.name'),
            (string) ($attrs['excerpt'] ?? $page->excerpt ?? 'Selected creative work and case studies by Visual Vibe Media.'),
            '/portfolio',
        );

        $publicProjects = $this->enrichPortfolio($this->contentResolver->resolvePortfolioProjects());
        $featured = array_slice(array_filter($publicProjects, static fn (array $p): bool => (bool) ($p['is_featured'] ?? false)), 0, 4);
        $socialProof = $this->contentResolver->resolveSocialProof();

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
            'filters' => ['category' => '', 'service' => '', 'industry' => '', 'q' => ''],
            'has_active_filters' => false,
            'filter_options' => $this->buildPublicFilterOptions(),
            'total_public_projects' => count($publicProjects),
            'featured_projects' => $featured,
            'featured_case_studies' => array_slice(array_filter($publicProjects, static fn (array $p): bool => (bool) ($p['has_case_study'] ?? false)), 0, 3),
            'projects' => array_slice($publicProjects, 0, self::DEFAULT_PER_PAGE),
            'pagination' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => self::DEFAULT_PER_PAGE,
                'total' => count($publicProjects),
                'from' => count($publicProjects) > 0 ? 1 : null,
                'to' => count($publicProjects) > 0 ? min(self::DEFAULT_PER_PAGE, count($publicProjects)) : null,
                'prev_page_url' => null,
                'next_page_url' => null,
                'links' => [],
            ],
            'showreel' => $this->resolveShowreelFromSections($sections),
            'clients' => $socialProof['clients'],
            'partners' => $socialProof['partners'],
            'contextual_cta' => $this->buildContextualEnquiryCta('Start a Project'),
            'seo' => $seo,
            'json_ld' => [],
        ];
    }

    /** @return array<string, mixed> */
    public function resolveProjectAdminPreview(PortfolioProject $project, Admin $admin, ?ContentRevision $revision = null): array
    {
        $project->loadMissing([
            'categories',
            'services',
            'industries',
            'client.industry',
            'client.mediaAssignments.mediaAsset.media',
            'caseStudy.sections.items.mediaAssignments.mediaAsset.media',
            'caseStudy.sections.mediaAssignments.mediaAsset.media',
            'caseStudy.mediaAssignments.mediaAsset.media',
            'mediaAssignments.mediaAsset.media',
            'metrics',
        ]);

        $snapshot = $revision !== null && ($revision->snapshot['schema_version'] ?? 1) >= 2
            ? $revision->snapshot
            : $this->graph->captureSnapshot($project);
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];

        $title = (string) ($attrs['title'] ?? $project->title);
        $slug = (string) ($attrs['slug'] ?? $project->slug);
        $media = $this->projectAdminPreviewMediaList(is_array($snapshot['media_assignments'] ?? null) ? $snapshot['media_assignments'] : [], $admin);

        $categories = $project->categories->map(fn (PortfolioCategory $c): array => ['name' => $c->name, 'slug' => $c->slug])->values()->all();
        if (array_key_exists('category_ids', $rels) && is_array($rels['category_ids'])) {
            $categories = PortfolioCategory::query()->whereKey(array_map('intval', $rels['category_ids']))->ordered()->get()
                ->map(fn (PortfolioCategory $c): array => ['name' => $c->name, 'slug' => $c->slug])->values()->all();
        }

        $serviceIds = is_array($rels['service_ids'] ?? null) ? $rels['service_ids'] : $project->services->pluck('id')->all();
        $industryIds = is_array($rels['industry_ids'] ?? null) ? $rels['industry_ids'] : $project->industries->pluck('id')->all();
        $services = $this->previewServicesByIds($serviceIds, $admin);
        $industries = $this->previewIndustriesByIds($industryIds, $admin);

        $caseStudyData = null;
        if ($project->caseStudy instanceof CaseStudy) {
            $csSnap = $revision !== null && $project->caseStudy->publishedRevision !== null
                ? $project->caseStudy->publishedRevision->snapshot
                : $this->graph->captureSnapshot($project->caseStudy);
            $csAttrs = is_array($csSnap['attributes'] ?? null) ? $csSnap['attributes'] : [];
            $caseStudyData = [
                'challenge_nodes' => $this->richText->toAst((string) ($csAttrs['challenge'] ?? $project->caseStudy->challenge ?? '')),
                'objectives_nodes' => $this->richText->toAst((string) ($csAttrs['objectives'] ?? $project->caseStudy->objectives ?? '')),
                'strategy_nodes' => $this->richText->toAst((string) ($csAttrs['strategy'] ?? $project->caseStudy->strategy ?? '')),
                'execution_nodes' => $this->richText->toAst((string) ($csAttrs['execution'] ?? $project->caseStudy->execution ?? '')),
                'outcomes_nodes' => $this->richText->toAst((string) ($csAttrs['outcomes'] ?? $project->caseStudy->outcomes ?? '')),
                'conclusion_nodes' => $this->richText->toAst((string) ($csAttrs['conclusion'] ?? $project->caseStudy->conclusion ?? '')),
                'sections' => $this->projectAdminSections($csSnap, $admin),
                'media' => $this->projectAdminPreviewMediaList(is_array($csSnap['media_assignments'] ?? null) ? $csSnap['media_assignments'] : [], $admin),
            ];
        }

        $clientName = $project->client !== null
            ? $project->client->name
            : ($attrs['display_client_name'] ?? $project->display_client_name);
        $approvedClient = $project->client !== null ? [
            'name' => $project->client->name,
            'slug' => $project->client->slug,
            'website_url' => $project->client->website_url && SafeDestination::external($project->client->website_url) ? $project->client->website_url : null,
            'industry' => $project->client->industry?->name,
            'logo' => $this->contentResolver->resolveAdminPreviewMediaDescriptor($project->client->mediaAssignments->first()?->mediaAsset),
        ] : null;

        $verifiedMetrics = $project->metrics
            ->filter(fn (ProjectMetric $m): bool => $m->is_public && $m->verification_status->value === 'verified')
            ->map(fn (ProjectMetric $m): array => [
                'label' => $m->label,
                'display_value' => $m->display_value ?? ($m->numeric_value !== null ? rtrim(rtrim((string) $m->numeric_value, '0'), '.') : null),
                'unit' => $m->unit,
                'measurement_period' => $m->measurement_period,
            ])
            ->values()
            ->all();

        $heroMedia = $media['hero'][0] ?? $media['featured'][0] ?? $media['card'][0] ?? null;
        $heroVariant = $this->determineHeroVariant($heroMedia);
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Our Work', 'href' => '/portfolio', 'available' => true],
            ['label' => $title, 'href' => '/portfolio/'.$slug, 'available' => true],
        ];
        $seo = $this->defaultSeo(
            $title.' | Our Work | '.config()->string('app.name'),
            (string) ($attrs['short_description'] ?? $project->short_description ?? ''),
            '/portfolio/'.$slug,
        );

        return [
            'is_preview' => true,
            'has_hero' => $heroMedia !== null && $heroVariant === 'cinematic',
            'hero_variant' => $heroVariant,
            'project' => [
                'id' => $project->id,
                'title' => $title,
                'slug' => $slug,
                'project_type' => (string) ($attrs['project_type'] ?? $project->project_type),
                'short_description' => $attrs['short_description'] ?? $project->short_description,
                'overview_nodes' => $this->richText->toAst((string) ($attrs['overview'] ?? $project->overview ?? '')),
                'client_name' => $clientName,
                'client' => $approvedClient,
                'location' => $attrs['location'] ?? $project->location,
                'project_date' => $project->project_date?->toDateString(),
                'started_at' => $project->started_at?->toDateString(),
                'completed_at' => $project->completed_at?->toDateString(),
                'year' => $project->completed_at?->format('Y') ?? $project->project_date?->format('Y'),
                'external_project_url' => $project->external_project_url,
                'is_featured' => (bool) ($attrs['is_featured'] ?? $project->is_featured),
                'canonical_path' => '/portfolio/'.$slug,
                'categories' => $categories,
                'media' => $media,
                'hero_media' => $heroMedia,
            ],
            'information' => [
                'client_name' => $clientName,
                'client' => $approvedClient,
                'industries' => array_map(static fn (array $i): string => (string) $i['name'], $industries),
                'services' => array_map(static fn (array $s): string => (string) $s['name'], $services),
                'categories' => array_values(array_map(static fn (array $c): string => (string) $c['name'], $categories)),
                'year' => $project->completed_at?->format('Y') ?? $project->project_date?->format('Y'),
                'duration' => $this->formatDuration($project->started_at?->toDateString(), $project->completed_at?->toDateString()),
                'location' => $attrs['location'] ?? $project->location,
                'project_type' => (string) ($attrs['project_type'] ?? $project->project_type),
                'external_project_url' => $project->external_project_url,
            ],
            'case_study' => $caseStudyData,
            'deliverables' => $this->collectCaseStudyDeliverables($caseStudyData),
            'gallery' => $this->collectProjectGallery($media, $caseStudyData),
            'videos' => $this->collectProjectVideos($media, $caseStudyData, $title),
            'metrics' => $verifiedMetrics,
            'testimonials' => [],
            'film_campaigns' => [],
            'related_services' => $services,
            'related_industries' => $industries,
            'related_projects' => [],
            'previous_project' => null,
            'next_project' => null,
            'breadcrumbs' => $breadcrumbs,
            'contextual_cta' => $this->buildContextualEnquiryCta('Discuss a Similar Project', $slug),
            'seo' => $seo,
            'json_ld' => [],
        ];
    }

    /** @return array{label: string, href: string, intended_href: string, target: string, rel: ?string, is_external: bool, available: bool} */
    public function buildContextualEnquiryCta(
        string $label,
        ?string $projectSlug = null,
        ?string $serviceSlug = null,
        ?string $industrySlug = null,
        ?string $mailSubject = null,
    ): array {
        $params = array_filter([
            'project' => $projectSlug,
            'service' => $serviceSlug,
            'industry' => $industrySlug,
        ], static fn (?string $v): bool => $v !== null && $v !== '');

        $intendedHref = '/contact'.($params !== [] ? '?'.http_build_query($params) : '');
        $contactAvailable = Route::has('public.contact.show');

        if ($contactAvailable) {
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

        $email = config()->string('site.email');
        $subject = $mailSubject ?? ($projectSlug ? 'Project Enquiry: '.$projectSlug : 'Project Enquiry — Visual Vibe Media');
        $mailto = 'mailto:'.$email.'?subject='.rawurlencode($subject);

        return [
            'label' => $label,
            'href' => $mailto,
            'intended_href' => $intendedHref,
            'target' => '_self',
            'rel' => null,
            'is_external' => true,
            'available' => true,
        ];
    }

    /** @return array{category: string, service: string, industry: string, q: string} */
    private function extractFilters(Request $request): array
    {
        return [
            'category' => trim((string) $request->query('category', '')),
            'service' => trim((string) $request->query('service', '')),
            'industry' => trim((string) $request->query('industry', '')),
            'q' => Str::limit(trim((string) $request->query('q', '')), 100, ''),
        ];
    }

    private function isValidSlug(string $slug): bool
    {
        return preg_match('/^[a-z0-9-]+$/', $slug) === 1;
    }

    /** @return list<array<string, mixed>> */
    private function resolveFeaturedProjects(): array
    {
        return $this->enrichPortfolio(array_values(
            PortfolioProject::query()
                ->published()
                ->featured()
                ->ordered()
                ->orderByDesc('id')
                ->limit(4)
                ->with(['publishedRevision', 'categories', 'client', 'services', 'caseStudy', 'mediaAssignments.mediaAsset.media'])
                ->get()
                ->map(fn (PortfolioProject $p): array => $this->contentResolver->resolvePortfolioProjectSummary($p))
                ->all(),
        ));
    }

    /**
     * @param  list<int>  $featuredIds
     * @return list<array<string, mixed>>
     */
    private function resolveFeaturedCaseStudies(array $featuredIds): array
    {
        $baseQuery = fn () => PortfolioProject::query()
            ->published()
            ->whereHas('caseStudy', fn (Builder $cs) => $cs->published())
            ->ordered()
            ->orderByDesc('id')
            ->with(['publishedRevision', 'categories', 'client', 'services', 'caseStudy', 'mediaAssignments.mediaAsset.media']);

        $preferred = $baseQuery()
            ->when($featuredIds !== [], fn (Builder $q) => $q->whereNotIn('id', $featuredIds))
            ->limit(3)
            ->get();

        if ($preferred->isEmpty()) {
            $preferred = $baseQuery()->limit(3)->get();
        }

        return $this->enrichPortfolio(array_values($preferred->map(
            fn (PortfolioProject $p): array => $this->contentResolver->resolvePortfolioProjectSummary($p),
        )->all()));
    }

    /** @return array{categories: list<array{name: string, slug: string, count: int}>, services: list<array{name: string, slug: string}>, industries: list<array{name: string, slug: string}>} */
    private function buildPublicFilterOptions(): array
    {
        $publicScope = static function (Builder $p): void {
            $p->where('status', PublicationStatus::Published)
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->where('is_demo', false)
                ->where('confidentiality_level', Confidentiality::Public);
        };

        $categories = [];
        foreach (PortfolioCategory::query()
            ->where('is_active', true)
            ->whereHas('projects', $publicScope)
            ->withCount(['projects as public_count' => $publicScope])
            ->ordered()
            ->get() as $c) {
            $categories[] = [
                'name' => $c->name,
                'slug' => $c->slug,
                'count' => (int) ($c->getAttribute('public_count') ?? 0),
            ];
        }

        $services = [];
        foreach (Service::query()
            ->published()
            ->whereHas('portfolioProjects', $publicScope)
            ->ordered()
            ->get() as $s) {
            $services[] = [
                'name' => $s->name,
                'slug' => $s->slug,
            ];
        }

        $industries = [];
        foreach (Industry::query()
            ->published()
            ->whereHas('portfolioProjects', $publicScope)
            ->ordered()
            ->get() as $i) {
            $industries[] = [
                'name' => $i->name,
                'slug' => $i->slug,
            ];
        }

        return [
            'categories' => $categories,
            'services' => $services,
            'industries' => $industries,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $categories
     * @param  list<array<string, mixed>>  $services
     * @param  list<array<string, mixed>>  $industries
     * @return list<array<string, mixed>>
     */
    private function resolveRelatedProjects(int $currentProjectId, array $categories, array $services, array $industries): array
    {
        $catSlugs = array_values(array_filter(array_map(static fn (array $c): string => (string) ($c['slug'] ?? ''), $categories)));
        $serviceSlugs = array_values(array_filter(array_map(static fn (array $s): string => (string) ($s['slug'] ?? ''), $services)));
        $industrySlugs = array_values(array_filter(array_map(static fn (array $i): string => (string) ($i['slug'] ?? ''), $industries)));

        $candidates = PortfolioProject::query()
            ->published()
            ->where('id', '!=', $currentProjectId)
            ->ordered()
            ->orderByDesc('id')
            ->with(['publishedRevision', 'categories', 'client', 'services', 'industries', 'caseStudy', 'mediaAssignments.mediaAsset.media'])
            ->limit(24)
            ->get();

        if ($candidates->isEmpty()) {
            return [];
        }

        $scored = $candidates->map(function (PortfolioProject $candidate) use ($catSlugs, $serviceSlugs, $industrySlugs): array {
            $cCats = $candidate->categories->where('is_active', true)->pluck('slug')->all();
            $cServs = $candidate->services->where('status', PublicationStatus::Published)->pluck('slug')->all();
            $cInds = $candidate->industries->where('status', PublicationStatus::Published)->pluck('slug')->all();

            $score = (count(array_intersect($catSlugs, $cCats)) * 4)
                + (count(array_intersect($serviceSlugs, $cServs)) * 3)
                + (count(array_intersect($industrySlugs, $cInds)) * 2);

            return [
                'score' => $score,
                'summary' => $this->contentResolver->resolvePortfolioProjectSummary($candidate),
            ];
        })->sort(static function (array $a, array $b): int {
            return $b['score'] <=> $a['score'];
        })->values();

        return $this->enrichPortfolio(array_values($scored->take(3)->map(static fn (array $row): array => $row['summary'])->all()));
    }

    /** @return array{previous: array{title: string, slug: string, href: string, client_name: ?string, card_media: ?array<string, mixed>}|null, next: array{title: string, slug: string, href: string, client_name: ?string, card_media: ?array<string, mixed>}|null} */
    private function resolveNeighborProjects(int $currentProjectId): array
    {
        $ordered = PortfolioProject::query()
            ->published()
            ->ordered()
            ->orderByDesc('id')
            ->with(['publishedRevision', 'client', 'mediaAssignments.mediaAsset.media'])
            ->get();

        if ($ordered->count() < 2) {
            return ['previous' => null, 'next' => null];
        }

        $idx = $ordered->search(static fn (PortfolioProject $p): bool => $p->id === $currentProjectId);
        if (! is_int($idx)) {
            return ['previous' => null, 'next' => null];
        }

        $prevModel = $idx > 0 ? $ordered->get($idx - 1) : null;
        $nextModel = $idx < ($ordered->count() - 1) ? $ordered->get($idx + 1) : null;

        $formatNeighbor = function (?PortfolioProject $p): ?array {
            if (! $p instanceof PortfolioProject) {
                return null;
            }
            $summary = $this->contentResolver->resolvePortfolioProjectSummary($p);

            return [
                'title' => (string) $summary['title'],
                'slug' => (string) $summary['slug'],
                'href' => '/portfolio/'.$summary['slug'],
                'client_name' => $summary['client_name'],
                'card_media' => $summary['card_media'],
            ];
        };

        return [
            'previous' => $formatNeighbor($prevModel),
            'next' => $formatNeighbor($nextModel),
        ];
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $media
     * @param  array<string, mixed>|null  $caseStudy
     * @return list<array<string, mixed>>
     */
    private function collectProjectGallery(array $media, ?array $caseStudy): array
    {
        $items = [];
        $seen = [];

        $appendList = static function (array $list, string $collectionKey) use (&$items, &$seen): void {
            foreach ($list as $descriptor) {
                if (! is_array($descriptor) || empty($descriptor['src'])) {
                    continue;
                }
                $id = (int) ($descriptor['id'] ?? 0);
                if ($id > 0 && isset($seen[$id])) {
                    continue;
                }
                if ($id > 0) {
                    $seen[$id] = true;
                }

                $aspect = isset($descriptor['aspect_ratio']) && is_numeric($descriptor['aspect_ratio']) ? (float) $descriptor['aspect_ratio'] : null;
                $fit = ($collectionKey === 'artwork' || ($aspect !== null && $aspect < 1.1)) ? 'contain' : 'cover';

                $items[] = [
                    'media' => $descriptor,
                    'caption' => $descriptor['caption'] ?? null,
                    'credit' => $descriptor['credit'] ?? null,
                    'collection' => $collectionKey,
                    'fit' => $fit,
                ];
            }
        };

        foreach (['gallery', 'artwork', 'press'] as $col) {
            if (is_array($media[$col] ?? null)) {
                $appendList($media[$col], $col);
            }
        }

        $csMedia = is_array($caseStudy['media'] ?? null) ? $caseStudy['media'] : [];
        foreach (['gallery', 'artwork'] as $col) {
            if (is_array($csMedia[$col] ?? null)) {
                $appendList($csMedia[$col], $col);
            }
        }

        if (is_array($caseStudy['sections'] ?? null)) {
            foreach ($caseStudy['sections'] as $section) {
                if (! is_array($section)) {
                    continue;
                }
                $secFit = ($section['config']['image_fit'] ?? null) === 'contain' ? 'contain' : null;
                $secMedia = is_array($section['media'] ?? null) ? $section['media'] : [];
                foreach (['gallery', 'artwork'] as $col) {
                    foreach (is_array($secMedia[$col] ?? null) ? $secMedia[$col] : [] as $descriptor) {
                        if (! is_array($descriptor) || empty($descriptor['src'])) {
                            continue;
                        }
                        $id = (int) ($descriptor['id'] ?? 0);
                        if ($id > 0 && isset($seen[$id])) {
                            continue;
                        }
                        if ($id > 0) {
                            $seen[$id] = true;
                        }
                        $aspect = isset($descriptor['aspect_ratio']) && is_numeric($descriptor['aspect_ratio']) ? (float) $descriptor['aspect_ratio'] : null;
                        $items[] = [
                            'media' => $descriptor,
                            'caption' => $descriptor['caption'] ?? null,
                            'credit' => $descriptor['credit'] ?? null,
                            'collection' => $col,
                            'fit' => $secFit ?? (($col === 'artwork' || ($aspect !== null && $aspect < 1.1)) ? 'contain' : 'cover'),
                        ];
                    }
                }
            }
        }

        return $items;
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $media
     * @param  array<string, mixed>|null  $caseStudy
     * @return list<array<string, mixed>>
     */
    private function collectProjectVideos(array $media, ?array $caseStudy, string $projectTitle): array
    {
        $videos = [];
        $defaultPoster = $media['poster'][0] ?? $media['thumbnail'][0] ?? $media['hero'][0] ?? null;

        foreach (is_array($media['video'] ?? null) ? $media['video'] : [] as $idx => $videoAsset) {
            if (empty($videoAsset['src'])) {
                continue;
            }
            $mime = (string) ($videoAsset['mime_type'] ?? '');
            if ($mime !== '' && ! str_starts_with($mime, 'video/')) {
                continue;
            }
            $videos[] = [
                'title' => ($videoAsset['alt'] ?? '') !== '' ? (string) $videoAsset['alt'] : $projectTitle.' — Video '.($idx + 1),
                'caption' => $videoAsset['caption'] ?? null,
                'source' => [
                    'provider' => 'managed',
                    'src' => (string) $videoAsset['src'],
                    'mimeType' => $mime !== '' ? $mime : 'video/mp4',
                ],
                'poster' => $defaultPoster,
            ];
        }

        if (is_array($caseStudy['sections'] ?? null)) {
            foreach ($caseStudy['sections'] as $section) {
                if (! is_array($section) || ($section['section_type'] ?? '') !== SectionType::Video->value) {
                    continue;
                }
                $poster = $section['media']['poster'][0] ?? $section['media']['thumbnail'][0] ?? $section['media']['featured'][0] ?? $defaultPoster;
                $provider = (string) ($section['config']['video_provider'] ?? '');
                $videoUrl = (string) ($section['config']['video_url'] ?? '');

                if (in_array($provider, ['youtube', 'vimeo'], true) && PublicContentResolver::isApprovedVideoUrl($videoUrl)) {
                    $videos[] = [
                        'title' => (string) ($section['heading'] ?? $projectTitle.' — Video'),
                        'caption' => $section['description'] ?? null,
                        'source' => [
                            'provider' => $provider,
                            'url' => $videoUrl,
                        ],
                        'poster' => $poster,
                    ];
                } elseif (is_array($section['media']['video'][0] ?? null) && ! empty($section['media']['video'][0]['src'])) {
                    $vAsset = $section['media']['video'][0];
                    $videos[] = [
                        'title' => (string) ($section['heading'] ?? $projectTitle.' — Video'),
                        'caption' => $section['description'] ?? ($vAsset['caption'] ?? null),
                        'source' => [
                            'provider' => 'managed',
                            'src' => (string) $vAsset['src'],
                            'mimeType' => (string) ($vAsset['mime_type'] ?? 'video/mp4'),
                        ],
                        'poster' => $poster,
                    ];
                }
            }
        }

        return $videos;
    }

    /**
     * @param  array<string, mixed>|null  $caseStudy
     * @return list<array<string, mixed>>
     */
    private function collectCaseStudyDeliverables(?array $caseStudy): array
    {
        if ($caseStudy === null || ! is_array($caseStudy['sections'] ?? null)) {
            return [];
        }

        $deliverables = [];
        foreach ($caseStudy['sections'] as $section) {
            if (! is_array($section) || ($section['section_type'] ?? '') !== SectionType::Deliverables->value) {
                continue;
            }
            foreach (is_array($section['items'] ?? null) ? $section['items'] : [] as $item) {
                if (! is_array($item) || trim((string) ($item['title'] ?? '')) === '') {
                    continue;
                }
                $deliverables[] = [
                    'title' => (string) $item['title'],
                    'category' => $item['subtitle'] ?? null,
                    'description' => $item['description'] ?? null,
                    'body_nodes' => is_array($item['body_nodes'] ?? null) ? $item['body_nodes'] : [],
                    'icon_key' => $item['icon_key'] ?? null,
                    'media' => $item['media']['featured'][0] ?? $item['media']['card'][0] ?? null,
                ];
            }
        }

        return $deliverables;
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return array<string, mixed>|null
     */
    private function resolveShowreelFromSections(array $sections): ?array
    {
        foreach ($sections as $section) {
            if (($section['section_key'] ?? '') !== 'agency-showreel' && ($section['section_type'] ?? '') !== SectionType::Video->value) {
                continue;
            }
            $poster = $section['media']['poster'][0] ?? $section['media']['featured'][0] ?? null;
            $provider = (string) ($section['config']['video_provider'] ?? '');
            $url = (string) ($section['config']['video_url'] ?? '');
            if (in_array($provider, ['youtube', 'vimeo'], true) && PublicContentResolver::isApprovedVideoUrl($url)) {
                return [
                    'title' => (string) ($section['heading'] ?? 'Agency Showreel'),
                    'description' => $section['description'] ?? null,
                    'poster' => $poster,
                    'source' => ['provider' => $provider, 'url' => $url],
                ];
            }
            $managed = $section['media']['video'][0] ?? null;
            if (is_array($managed) && ! empty($managed['src'])) {
                return [
                    'title' => (string) ($section['heading'] ?? 'Agency Showreel'),
                    'description' => $section['description'] ?? null,
                    'poster' => $poster,
                    'source' => [
                        'provider' => 'managed',
                        'src' => (string) $managed['src'],
                        'mimeType' => (string) ($managed['mime_type'] ?? 'video/mp4'),
                    ],
                ];
            }
        }

        return null;
    }

    /** @param array<string, mixed>|null $heroMedia */
    private function determineHeroVariant(?array $heroMedia): string
    {
        if ($heroMedia === null) {
            return 'editorial';
        }

        $ratio = isset($heroMedia['aspect_ratio']) && is_numeric($heroMedia['aspect_ratio'])
            ? (float) $heroMedia['aspect_ratio']
            : null;

        if ($ratio !== null && $ratio < 1.2) {
            return 'split';
        }

        return 'cinematic';
    }

    private function formatDuration(?string $startedAt, ?string $completedAt): ?string
    {
        if ($startedAt === null || $completedAt === null) {
            return null;
        }

        return $startedAt.' — '.$completedAt;
    }

    /** @param list<array<string, mixed>> $services */
    private function firstStandardServiceSlug(array $services): ?string
    {
        foreach ($services as $service) {
            $slug = $service['slug'] ?? null;
            if (is_string($slug) && $slug !== '' && $slug !== 'film-entertainment-promotions') {
                return $slug;
            }
        }

        return is_string($services[0]['slug'] ?? null) ? $services[0]['slug'] : null;
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     */
    private function resolvePerPage(array $sections): int
    {
        foreach ($sections as $section) {
            if (($section['section_key'] ?? '') === 'portfolio-showcase' && isset($section['config']['per_page']) && is_numeric($section['config']['per_page'])) {
                return max(6, min(24, (int) $section['config']['per_page']));
            }
        }

        return self::DEFAULT_PER_PAGE;
    }

    /**
     * @param  array<mixed>  $links
     * @return list<array{label: string, url: ?string, active: bool}>
     */
    private function buildPaginationLinks(array $links): array
    {
        $out = [];
        foreach ($links as $link) {
            if (! is_array($link)) {
                continue;
            }
            $out[] = [
                'label' => strip_tags((string) ($link['label'] ?? '')),
                'url' => is_string($link['url'] ?? null) ? $this->toRelativePaginationUrl($link['url']) : null,
                'active' => (bool) ($link['active'] ?? false),
            ];
        }

        return $out;
    }

    private function toRelativePaginationUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);
        $relative = ($path !== '' ? $path : '/portfolio').(is_string($query) && $query !== '' ? '?'.$query : '');

        return SafeDestination::internal($relative) ? $relative : null;
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private function finalizeSections(array $sections): array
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
                    $item['cta'] = $this->applyPhasedCtaAvailability($item['cta']);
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
    private function applyPhasedCtaAvailability(array $cta): array
    {
        $href = (string) ($cta['href'] ?? '');
        $path = '/'.ltrim(explode('?', explode('#', $href)[0])[0], '/');
        if ($path === '//') {
            $path = '/';
        }

        if ($path === '/contact') {
            return $this->buildContextualEnquiryCta((string) ($cta['label'] ?? 'Start a Project'));
        }

        $routeMap = [
            '/' => 'public.home',
            '/about' => 'public.about',
            '/services' => 'public.services.index',
            '/industries' => 'public.industries.index',
            '/portfolio' => 'public.portfolio.index',
            '/film-promotions' => 'public.film-promotions',
        ];

        if (isset($routeMap[$path])) {
            $cta['available'] = Route::has($routeMap[$path]);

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

    /**
     * @param  array<string, mixed>  $snapshot
     * @return list<array<string, mixed>>
     */
    private function projectAdminSections(array $snapshot, Admin $admin): array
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
                if (is_array($cta)) {
                    $cta = $this->applyPhasedCtaAvailability($cta);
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
     * @param  array<mixed>  $ids
     * @return list<array<string, mixed>>
     */
    private function previewServicesByIds(array $ids, Admin $admin): array
    {
        $cleanIds = array_values(array_unique(array_map('intval', $ids)));
        if ($cleanIds === []) {
            return [];
        }

        $models = Service::query()->whereKey($cleanIds)->with(['mediaAssignments.mediaAsset.media'])->get()->keyBy('id');
        $out = [];
        foreach ($cleanIds as $id) {
            $service = $models->get($id);
            if ($service instanceof Service) {
                $cardAssignment = $service->mediaAssignments->firstWhere('collection_key.value', 'card') ?? $service->mediaAssignments->first();
                $out[] = [
                    'id' => $service->id,
                    'name' => $service->name,
                    'slug' => $service->slug,
                    'short_description' => $service->short_description,
                    'icon_key' => $service->icon_key,
                    'destination_type' => $service->destination_type->value,
                    'href' => $service->destination_type === ServiceDestination::DedicatedPage ? ($service->destination_url ?? '/film-promotions') : '/services/'.$service->slug,
                    'is_featured' => $service->is_featured,
                    'available' => $service->destination_type === ServiceDestination::DedicatedPage ? Route::has('public.film-promotions') : true,
                    'card_media' => ($cardAssignment !== null && $cardAssignment->mediaAsset !== null && $this->media->canAdminAccessAsset($admin, $cardAssignment->mediaAsset))
                        ? $this->contentResolver->resolveAdminPreviewMediaDescriptor($cardAssignment->mediaAsset)
                        : null,
                ];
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
            $industry = $models->get($id);
            if ($industry instanceof Industry) {
                $cardAssignment = $industry->mediaAssignments->firstWhere('collection_key.value', 'card') ?? $industry->mediaAssignments->first();
                $out[] = [
                    'id' => $industry->id,
                    'name' => $industry->name,
                    'slug' => $industry->slug,
                    'short_description' => $industry->short_description,
                    'icon_key' => $industry->icon_key,
                    'href' => '/industries/'.$industry->slug,
                    'is_featured' => $industry->is_featured,
                    'available' => true,
                    'card_media' => ($cardAssignment !== null && $cardAssignment->mediaAsset !== null && $this->media->canAdminAccessAsset($admin, $cardAssignment->mediaAsset))
                        ? $this->contentResolver->resolveAdminPreviewMediaDescriptor($cardAssignment->mediaAsset)
                        : null,
                ];
            }
        }

        return $out;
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
     * @param  array{category: string, service: string, industry: string, q: string}  $filters
     * @return array<string, mixed>
     */
    private function emptyIndexPayload(array $seo, array $breadcrumbs, array $filters): array
    {
        return [
            'is_published' => false,
            'has_hero' => false,
            'page' => null,
            'breadcrumbs' => $breadcrumbs,
            'sections' => [],
            'filters' => $filters,
            'has_active_filters' => false,
            'filter_options' => ['categories' => [], 'services' => [], 'industries' => []],
            'total_public_projects' => 0,
            'featured_projects' => [],
            'featured_case_studies' => [],
            'projects' => [],
            'pagination' => [
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => self::DEFAULT_PER_PAGE,
                'total' => 0,
                'from' => null,
                'to' => null,
                'prev_page_url' => null,
                'next_page_url' => null,
                'links' => [],
            ],
            'showreel' => null,
            'clients' => [],
            'partners' => [],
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
     * @param  list<array<string, mixed>>  $projects
     * @return list<array<string, mixed>>
     */
    private function buildIndexJsonLd(array $breadcrumbs, array $seo, array $projects): array
    {
        $base = rtrim(config()->string('site.canonical_url'), '/');
        $schemas = [
            $this->buildBreadcrumbJsonLd($breadcrumbs),
            [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => (string) ($seo['title'] ?? 'Our Work'),
                'description' => (string) ($seo['description'] ?? ''),
                'url' => (string) ($seo['canonical'] ?? $base.'/portfolio'),
            ],
        ];

        if ($projects !== []) {
            $listItems = [];
            foreach ($projects as $idx => $project) {
                $listItems[] = [
                    '@type' => 'ListItem',
                    'position' => $idx + 1,
                    'name' => (string) ($project['title'] ?? ''),
                    'url' => $base.$project['href'],
                ];
            }
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'ItemList',
                'itemListElement' => $listItems,
            ];
        }

        return $schemas;
    }

    /**
     * @param  list<array{label: string, href: string, available: bool}>  $breadcrumbs
     * @param  array<string, mixed>  $seo
     * @param  array<string, mixed>  $resolved
     * @param  list<array<string, mixed>>  $videos
     * @return list<array<string, mixed>>
     */
    private function buildShowJsonLd(array $breadcrumbs, array $seo, array $resolved, array $videos): array
    {
        $schemas = [
            $this->buildBreadcrumbJsonLd($breadcrumbs),
            [
                '@context' => 'https://schema.org',
                '@type' => 'CreativeWork',
                'name' => (string) $resolved['title'],
                'description' => (string) ($seo['description'] ?? $resolved['short_description'] ?? ''),
                'url' => (string) ($seo['canonical'] ?? ''),
            ],
        ];

        foreach ($videos as $video) {
            if (($video['source']['provider'] ?? '') === 'managed' && ! empty($video['source']['src'])) {
                $schemas[] = [
                    '@context' => 'https://schema.org',
                    '@type' => 'VideoObject',
                    'name' => (string) $video['title'],
                    'description' => (string) ($video['caption'] ?? $seo['description'] ?? $resolved['title']),
                    'contentUrl' => (string) $video['source']['src'],
                ];
            }
        }

        return $schemas;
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
