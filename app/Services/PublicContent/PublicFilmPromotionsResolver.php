<?php

namespace App\Services\PublicContent;

use App\Enums\ActivityType;
use App\Enums\EnquiryType;
use App\Enums\SectionType;
use App\Enums\ServiceDestination;
use App\Models\Admin;
use App\Models\ContentRevision;
use App\Models\Faq;
use App\Models\FilmCampaign;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\ReusableBlock;
use App\Models\Service;
use App\Services\Editorial\ContentGraphService;
use App\Services\Media\MediaService;
use App\Services\RichText\RichTextSanitizer;
use App\Support\SafeDestination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Authoritative Phase 09N assembler for the dedicated Film & Entertainment Promotions page
 * (`GET /film-promotions`), authorized CMS preview (`/admin/pages/{page}/preview`),
 * and individual Film Campaign preview (`/admin/film-campaigns/{campaign}/preview`).
 */
final class PublicFilmPromotionsResolver
{
    public const string CANONICAL_PATH = '/film-promotions';

    public const string SERVICE_SLUG = 'film-entertainment-promotions';

    public const string INDUSTRY_SLUG = 'film-entertainment';

    public function __construct(
        private readonly PublicContentResolver $contentResolver,
        private readonly ContentGraphService $graph,
        private readonly MediaService $media,
        private readonly RichTextSanitizer $richText,
    ) {}

    /** @return array<string, mixed> */
    public function resolvePublic(): array
    {
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Film Promotions', 'href' => self::CANONICAL_PATH, 'available' => true],
        ];
        $seo = $this->defaultSeo(
            'Film & Entertainment Promotions | '.config()->string('app.name'),
            'Explore film promotion services from Visual Vibe Media, including pre-release marketing, theatrical release campaigns, influencer collaborations, movie digital promotions and film publicity.',
        );
        $contextualCta = $this->buildFilmEnquiryCta();

        try {
            if (! Schema::hasTable('pages')) {
                return $this->emptyPayload($breadcrumbs, $seo, $contextualCta);
            }

            $page = $this->contentResolver->resolvePage('film-promotions');
            $service = $this->resolvePublicFilmService();
            $filmIndustry = $this->resolvePublicFilmIndustry();
            $relatedServices = $this->resolveRelatedServices();
            $featuredCampaigns = $this->enrichCampaigns($this->contentResolver->resolveFilmCampaigns());
            $collaborations = $this->collectCampaignCollaborations($featuredCampaigns);
            $mediaCoverage = $this->collectCampaignMediaCoverage($featuredCampaigns);
            $relatedProjects = $this->resolveRelatedFilmProjects();
            $faqs = $this->resolvePublishedFilmFaqs($page);

            if ($page === null) {
                $fallbackSeo = $this->buildPublicSeo(null, $service, $seo);

                return [
                    'is_published' => false,
                    'is_preview' => false,
                    'has_hero' => false,
                    'page' => null,
                    'breadcrumbs' => $breadcrumbs,
                    'service' => $service,
                    'film_industry' => $filmIndustry,
                    'sections' => [],
                    'related_services' => $relatedServices,
                    'featured_campaigns' => $featuredCampaigns,
                    'collaborations' => $collaborations,
                    'media_coverage' => $mediaCoverage,
                    'related_projects' => $relatedProjects,
                    'faqs' => $faqs,
                    'contextual_cta' => $contextualCta,
                    'seo' => $fallbackSeo,
                    'json_ld' => $this->buildJsonLd($breadcrumbs, $fallbackSeo, $featuredCampaigns, $faqs),
                ];
            }

            $rawSections = is_array($page['sections'] ?? null) ? array_values($page['sections']) : [];
            $sections = $this->finalizeSections(array_values(array_filter($rawSections, 'is_array')), $contextualCta);

            $serviceLimit = $this->resolveSectionLimit($sections, SectionType::ServicesGrid->value, 8);
            $campaignLimit = $this->resolveSectionLimit($sections, SectionType::PortfolioShowcase->value, 6);
            $boundedCampaigns = array_slice($featuredCampaigns, 0, $campaignLimit);

            $resolvedSeo = $this->buildPublicSeo(is_array($page['seo'] ?? null) ? $page['seo'] : null, $service, $seo);

            return [
                'is_published' => true,
                'is_preview' => false,
                'has_hero' => $this->hasHeroSection($sections),
                'page' => [
                    'id' => $page['id'],
                    'title' => $page['title'],
                    'slug' => $page['slug'],
                    'published_at' => $page['published_at'] ?? null,
                ],
                'breadcrumbs' => $breadcrumbs,
                'service' => $service,
                'film_industry' => $filmIndustry,
                'sections' => $sections,
                'related_services' => array_slice($relatedServices, 0, $serviceLimit),
                'featured_campaigns' => $boundedCampaigns,
                'collaborations' => $this->collectCampaignCollaborations($boundedCampaigns),
                'media_coverage' => $this->collectCampaignMediaCoverage($boundedCampaigns),
                'related_projects' => $relatedProjects,
                'faqs' => $faqs,
                'contextual_cta' => $contextualCta,
                'seo' => $resolvedSeo,
                'json_ld' => $this->buildJsonLd($breadcrumbs, $resolvedSeo, $boundedCampaigns, $faqs),
            ];
        } catch (Throwable) {
            return $this->emptyPayload($breadcrumbs, $seo, $contextualCta);
        }
    }

    /** @return array<string, mixed> */
    public function resolveAdminPreview(Page $page, Admin $admin, ?ContentRevision $revision = null): array
    {
        $snapshot = $revision !== null && ($revision->snapshot['schema_version'] ?? 1) >= 2
            ? $revision->snapshot
            : $this->graph->captureSnapshot($page);

        $contextualCta = $this->buildFilmEnquiryCta();
        $sections = $this->finalizeSections($this->projectAdminSections($snapshot, $admin), $contextualCta);
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];

        $relatedServices = $this->resolvePreviewRelatedServices($admin);
        $serviceLimit = $this->resolveSectionLimit($sections, SectionType::ServicesGrid->value, 8);
        $featuredCampaigns = $this->enrichCampaigns($this->contentResolver->resolveFilmCampaigns());
        $campaignLimit = $this->resolveSectionLimit($sections, SectionType::PortfolioShowcase->value, 6);
        $boundedCampaigns = array_slice($featuredCampaigns, 0, $campaignLimit);

        $faqIds = is_array($rels['faq_ids'] ?? null)
            ? array_values(array_unique(array_map('intval', $rels['faq_ids'])))
            : array_values($page->faqAssignments()->pluck('faq_id')->map(fn (mixed $v): int => (int) $v)->all());

        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Film Promotions', 'href' => self::CANONICAL_PATH, 'available' => true],
        ];
        $seo = $this->defaultSeo(
            'Film & Entertainment Promotions | '.config()->string('app.name'),
            'Authorized preview of the Film & Entertainment Promotions page.',
        );

        return [
            'is_published' => true,
            'is_preview' => true,
            'has_hero' => $this->hasHeroSection($sections),
            'page' => [
                'id' => $page->id,
                'title' => (string) ($attrs['title'] ?? $page->title),
                'slug' => $page->slug,
                'published_at' => $page->published_at?->utc()->toIso8601String(),
            ],
            'breadcrumbs' => $breadcrumbs,
            'service' => $this->resolvePreviewFilmService($admin),
            'film_industry' => $this->resolvePreviewFilmIndustry($admin),
            'sections' => $sections,
            'related_services' => array_slice($relatedServices, 0, $serviceLimit),
            'featured_campaigns' => $boundedCampaigns,
            'collaborations' => $this->collectCampaignCollaborations($boundedCampaigns),
            'media_coverage' => $this->collectCampaignMediaCoverage($boundedCampaigns),
            'related_projects' => $this->resolveRelatedFilmProjects(),
            'faqs' => $this->resolvePreviewFaqs($faqIds),
            'contextual_cta' => $contextualCta,
            'seo' => $seo,
            'json_ld' => [],
        ];
    }

    /** @return array<string, mixed> */
    public function resolveCampaignAdminPreview(FilmCampaign $campaign, Admin $admin, ?ContentRevision $revision = null): array
    {
        $campaign->load([
            'stages',
            'activities.stage:id,stage_type,title',
            'activities.mediaAssignments.mediaAsset.media',
            'metrics',
            'services.mediaAssignments.mediaAsset.media',
            'client.mediaAssignments.mediaAsset.media',
            'portfolioProject.caseStudy',
            'mediaAssignments.mediaAsset.media',
        ]);

        $snapshot = $revision !== null && ($revision->snapshot['schema_version'] ?? 1) >= 2
            ? $revision->snapshot
            : $this->graph->captureSnapshot($campaign);
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];

        $media = $this->projectAdminPreviewMediaList(
            is_array($snapshot['media_assignments'] ?? null) ? $snapshot['media_assignments'] : [],
            $admin,
        );
        if ($media === [] && $campaign->mediaAssignments->isNotEmpty()) {
            $fallbackAssignments = $campaign->mediaAssignments->map(fn ($a): array => [
                'media_asset_id' => $a->media_asset_id,
                'collection_key' => $a->collection_key->value,
                'alt_text_override' => $a->alt_text_override,
                'caption_override' => $a->caption_override,
            ])->all();
            $media = $this->projectAdminPreviewMediaList($fallbackAssignments, $admin);
        }

        $activities = $campaign->activities->map(function ($a) use ($admin, $campaign, $attrs): array {
            $fallback = $a->mediaAssignments->map(fn ($m): array => [
                'media_asset_id' => $m->media_asset_id,
                'collection_key' => $m->collection_key->value,
                'alt_text_override' => $m->alt_text_override,
                'caption_override' => $m->caption_override,
            ])->all();
            $aMedia = $this->projectAdminPreviewMediaList($fallback, $admin);

            return [
                'id' => $a->id,
                'title' => $a->title,
                'activity_type' => $a->activity_type->value,
                'stage_type' => $a->stage?->stage_type->value,
                'stage_title' => $a->stage?->title,
                'description' => $a->description,
                'published_date' => ($a->completed_at ?? $a->scheduled_at)?->toDateString(),
                'external_url' => $a->external_url && SafeDestination::external($a->external_url) ? $a->external_url : null,
                'is_public' => $a->is_public,
                'media' => $aMedia,
                'film_title' => (string) ($attrs['film_title'] ?? $campaign->film_title),
                'campaign_slug' => $campaign->slug,
            ];
        })->values()->all();

        $collaborations = array_values(array_map(static fn (array $a): array => [
            'id' => $a['id'],
            'title' => $a['title'],
            'role' => $a['activity_type'] === ActivityType::CelebrityCollaboration->value ? 'Celebrity Collaboration' : 'Influencer Collaboration',
            'activity_type' => $a['activity_type'],
            'film_title' => $a['film_title'],
            'campaign_slug' => $a['campaign_slug'],
            'description' => $a['description'],
            'external_url' => $a['external_url'],
            'portrait_media' => $a['media']['avatar'][0] ?? $a['media']['featured'][0] ?? $a['media']['thumbnail'][0] ?? null,
        ], array_filter($activities, static fn (array $a): bool => in_array($a['activity_type'], [
            ActivityType::CelebrityCollaboration->value,
            ActivityType::InfluencerCollaboration->value,
        ], true))));

        $mediaCoverage = array_values(array_map(static fn (array $a): array => [
            'id' => $a['id'],
            'title' => $a['title'],
            'coverage_type' => $a['activity_type'],
            'coverage_kind' => $a['activity_type'] === ActivityType::MediaInterview->value
                ? 'Media Interview'
                : ($a['activity_type'] === ActivityType::PremiereEvent->value ? 'Promotional Event Coverage' : 'Press Coverage'),
            'film_title' => $a['film_title'],
            'campaign_slug' => $a['campaign_slug'],
            'description' => $a['description'],
            'published_date' => $a['published_date'],
            'external_url' => $a['external_url'],
            'thumbnail' => $a['media']['thumbnail'][0] ?? $a['media']['press'][0] ?? $a['media']['featured'][0] ?? null,
        ], array_filter($activities, static fn (array $a): bool => in_array($a['activity_type'], [
            ActivityType::PressMeet->value,
            ActivityType::MediaInterview->value,
            ActivityType::PremiereEvent->value,
        ], true))));

        $gallery = [];
        $seen = [];
        foreach (['gallery', 'press', 'artwork'] as $col) {
            foreach ($media[$col] ?? [] as $descriptor) {
                $id = (int) ($descriptor['id'] ?? 0);
                if ($id > 0 && isset($seen[$id])) {
                    continue;
                }
                if ($id > 0) {
                    $seen[$id] = true;
                }
                $gallery[] = [
                    'media' => $descriptor,
                    'caption' => $descriptor['caption'] ?? null,
                    'credit' => $descriptor['credit'] ?? null,
                    'collection' => $col,
                    'fit' => ($descriptor['aspect_ratio'] ?? null) !== null && (float) $descriptor['aspect_ratio'] < 1.1 ? 'contain' : 'cover',
                ];
            }
        }

        $posterMedia = $media['poster'][0] ?? $media['featured'][0] ?? null;
        $bannerMedia = $media['hero'][0] ?? $media['featured'][0] ?? null;
        $filmTitle = (string) ($attrs['film_title'] ?? $campaign->film_title);
        $plainOverview = trim(strip_tags((string) ($attrs['campaign_overview'] ?? $campaign->campaign_overview ?? '')));
        $video = $this->resolvePreviewCampaignVideo($media, array_values($activities), $posterMedia ?? $bannerMedia, $filmTitle);

        $serviceIds = array_values(array_unique(array_map('intval', is_array($rels['service_ids'] ?? null) ? $rels['service_ids'] : $campaign->services->pluck('id')->all())));
        $services = $serviceIds !== []
            ? Service::query()->whereKey($serviceIds)->with(['mediaAssignments.mediaAsset.media'])->get()->map(function (Service $s) use ($admin): array {
                $cardAssignment = $s->mediaAssignments->firstWhere('collection_key.value', 'card') ?? $s->mediaAssignments->first();

                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'slug' => $s->slug,
                    'short_description' => $s->short_description,
                    'icon_key' => $s->icon_key,
                    'destination_type' => $s->destination_type->value,
                    'href' => $s->destination_type === ServiceDestination::DedicatedPage ? ($s->destination_url ?? self::CANONICAL_PATH) : '/services/'.$s->slug,
                    'is_featured' => $s->is_featured,
                    'available' => true,
                    'card_media' => ($cardAssignment !== null && $cardAssignment->mediaAsset !== null && $this->media->canAdminAccessAsset($admin, $cardAssignment->mediaAsset))
                        ? $this->contentResolver->resolveAdminPreviewMediaDescriptor($cardAssignment->mediaAsset)
                        : null,
                ];
            })->values()->all()
            : [];

        $linkedProject = $campaign->portfolioProject;
        $portfolioHref = ($linkedProject instanceof PortfolioProject && ! $linkedProject->trashed())
            ? '/portfolio/'.$linkedProject->slug
            : null;

        return [
            'is_preview' => true,
            'id' => $campaign->id,
            'title' => (string) ($attrs['title'] ?? $campaign->title),
            'slug' => $campaign->slug,
            'film_title' => $filmTitle,
            'production_house' => $attrs['production_house'] ?? $campaign->production_house,
            'client' => null,
            'language' => $attrs['language'] ?? $campaign->language,
            'genre' => $attrs['genre'] ?? $campaign->genre,
            'release_date' => $campaign->release_date?->toDateString(),
            'stage_label' => $campaign->stages->first()?->title,
            'short_description' => $plainOverview !== '' ? Str::limit($plainOverview, 150) : null,
            'href' => $portfolioHref ?? self::CANONICAL_PATH,
            'portfolio_slug' => $linkedProject?->slug,
            'portfolio_href' => $portfolioHref,
            'has_case_study' => (bool) $linkedProject?->caseStudy,
            'available' => $portfolioHref !== null,
            'campaign_overview_nodes' => $this->richText->toAst((string) ($attrs['campaign_overview'] ?? $campaign->campaign_overview ?? '')),
            'is_featured' => (bool) ($attrs['is_featured'] ?? $campaign->is_featured),
            'poster_media' => $posterMedia,
            'banner_media' => $bannerMedia,
            'gallery' => $gallery,
            'video' => $video,
            'media' => $media,
            'stages' => $campaign->stages->map(fn ($stage): array => [
                'stage_type' => $stage->stage_type->value,
                'title' => $stage->title,
                'description' => $stage->description,
            ])->values()->all(),
            'collaborations' => $collaborations,
            'media_coverage' => $mediaCoverage,
            'public_activities' => array_values(array_map(static fn (array $a): array => [
                'id' => $a['id'],
                'title' => $a['title'],
                'activity_type' => $a['activity_type'],
                'stage_type' => $a['stage_type'],
                'stage_title' => $a['stage_title'],
                'description' => $a['description'],
                'external_url' => $a['external_url'],
            ], $activities)),
            'metrics' => $campaign->metrics->map(fn ($m): array => [
                'id' => $m->id,
                'label' => $m->label,
                'display_value' => $m->display_value ?? ($m->numeric_value !== null ? rtrim(rtrim((string) $m->numeric_value, '0'), '.') : null),
                'unit' => $m->unit,
                'measurement_period' => $m->measurement_period,
                'is_verified' => $m->verification_status->value === 'verified' && $m->is_public,
            ])->values()->all(),
            'services' => $services,
        ];
    }

    /** @return array<string, mixed> */
    public function buildFilmEnquiryCta(string $label = 'Discuss Your Film Campaign'): array
    {
        $params = [
            'type' => EnquiryType::FilmPromotion->value,
            'service' => self::SERVICE_SLUG,
        ];
        $intendedHref = '/contact?'.http_build_query($params);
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

        return [
            'label' => $label,
            'href' => 'mailto:'.$email.'?subject='.rawurlencode('Film & Entertainment Promotion Campaign Enquiry'),
            'intended_href' => $intendedHref,
            'target' => '_self',
            'rel' => null,
            'is_external' => true,
            'available' => true,
        ];
    }

    /** @return array<string, mixed>|null */
    private function resolvePublicFilmService(): ?array
    {
        foreach ($this->contentResolver->resolveServices() as $service) {
            if (($service['slug'] ?? null) === self::SERVICE_SLUG) {
                $service['available'] = true;

                return $service;
            }
        }

        return null;
    }

    /** @return array<string, mixed>|null */
    private function resolvePublicFilmIndustry(): ?array
    {
        foreach ($this->contentResolver->resolveIndustries() as $industry) {
            if (($industry['slug'] ?? null) === self::INDUSTRY_SLUG) {
                $industry['available'] = Route::has('public.industries.show');

                return $industry;
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>> */
    private function resolveRelatedServices(): array
    {
        $detailExists = Route::has('public.services.show');
        $out = [];

        foreach ($this->contentResolver->resolveServices() as $service) {
            if (($service['slug'] ?? null) === self::SERVICE_SLUG) {
                continue;
            }

            $service['available'] = $detailExists;
            $out[] = $service;
        }

        return $out;
    }

    /** @return list<array<string, mixed>> */
    private function resolveRelatedFilmProjects(): array
    {
        $detailExists = Route::has('public.portfolio.show');

        return array_values(PortfolioProject::query()
            ->published()
            ->where(function (Builder $q): void {
                $q->whereHas('services', fn (Builder $s) => $s->where('slug', self::SERVICE_SLUG))
                    ->orWhereHas('industries', fn (Builder $i) => $i->where('slug', self::INDUSTRY_SLUG));
            })
            ->orderByDesc('is_featured')
            ->ordered()
            ->orderByDesc('id')
            ->limit(4)
            ->with(['publishedRevision', 'categories', 'client', 'services', 'caseStudy', 'mediaAssignments.mediaAsset.media'])
            ->get()
            ->map(function (PortfolioProject $project) use ($detailExists): array {
                $summary = $this->contentResolver->resolvePortfolioProjectSummary($project);
                $summary['available'] = $detailExists;

                return $summary;
            })
            ->all());
    }

    /**
     * @param  array<string, mixed>|null  $page
     * @return list<array<string, mixed>>
     */
    private function resolvePublishedFilmFaqs(?array $page): array
    {
        $byId = [];

        if (is_array($page['faqs'] ?? null)) {
            foreach ($page['faqs'] as $faq) {
                if (is_array($faq) && isset($faq['id'])) {
                    $byId[(int) $faq['id']] = $faq;
                }
            }
        }

        $service = Service::query()
            ->published()
            ->where('slug', self::SERVICE_SLUG)
            ->first();

        if ($service instanceof Service) {
            $serviceFaqIds = $service->faqAssignments()->pluck('faq_id')->all();
            if ($serviceFaqIds !== []) {
                foreach (Faq::query()->published()->whereKey($serviceFaqIds)->with('publishedRevision')->ordered()->get() as $faq) {
                    $byId[$faq->id] ??= $this->projectPublishedFaq($faq);
                }
            }
        }

        $categoryFaqs = Faq::query()
            ->published()
            ->whereHas('faqCategory', fn (Builder $q) => $q->where('slug', 'film-promotions'))
            ->with('publishedRevision')
            ->ordered()
            ->get();

        foreach ($categoryFaqs as $faq) {
            $byId[$faq->id] ??= $this->projectPublishedFaq($faq);
        }

        return array_values($byId);
    }

    /** @return array<string, mixed> */
    private function projectPublishedFaq(Faq $faq): array
    {
        $attrs = is_array($faq->publishedRevision?->snapshot['attributes'] ?? null)
            ? $faq->publishedRevision->snapshot['attributes']
            : [];

        return [
            'id' => $faq->id,
            'question' => (string) ($attrs['question'] ?? $faq->question),
            'answer_nodes' => $this->richText->toAst((string) ($attrs['answer'] ?? $faq->answer)),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $campaigns
     * @return list<array<string, mixed>>
     */
    private function enrichCampaigns(array $campaigns): array
    {
        $portfolioAvailable = Route::has('public.portfolio.show');

        return array_map(static function (array $campaign) use ($portfolioAvailable): array {
            $hasPortfolioLink = is_string($campaign['portfolio_href'] ?? null) && $campaign['portfolio_href'] !== '';
            $campaign['available'] = $hasPortfolioLink && $portfolioAvailable;

            return $campaign;
        }, $campaigns);
    }

    /**
     * @param  list<array<string, mixed>>  $campaigns
     * @return list<array<string, mixed>>
     */
    private function collectCampaignCollaborations(array $campaigns): array
    {
        $all = [];
        $seen = [];
        foreach ($campaigns as $campaign) {
            foreach (is_array($campaign['collaborations'] ?? null) ? $campaign['collaborations'] : [] as $item) {
                if (! is_array($item) || isset($seen[$item['id'] ?? ''])) {
                    continue;
                }
                if (isset($item['id'])) {
                    $seen[$item['id']] = true;
                }
                $all[] = $item;
            }
        }

        return $all;
    }

    /**
     * @param  list<array<string, mixed>>  $campaigns
     * @return list<array<string, mixed>>
     */
    private function collectCampaignMediaCoverage(array $campaigns): array
    {
        $all = [];
        $seen = [];
        foreach ($campaigns as $campaign) {
            foreach (is_array($campaign['media_coverage'] ?? null) ? $campaign['media_coverage'] : [] as $item) {
                if (! is_array($item) || isset($seen[$item['id'] ?? ''])) {
                    continue;
                }
                if (isset($item['id'])) {
                    $seen[$item['id']] = true;
                }
                $all[] = $item;
            }
        }

        return $all;
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @param  array<string, mixed>  $contextualCta
     * @return list<array<string, mixed>>
     */
    private function finalizeSections(array $sections, array $contextualCta): array
    {
        foreach ($sections as &$section) {
            if (! is_array($section['items'] ?? null)) {
                $section['items'] = [];

                continue;
            }

            foreach ($section['items'] as &$item) {
                if (! is_array($item) || ! is_array($item['cta'] ?? null)) {
                    continue;
                }
                $item['cta'] = $this->resolveSectionCta($item['cta'], $contextualCta);
            }
            unset($item);

            if (is_array($section['config']['secondary_cta'] ?? null)) {
                $section['config']['secondary_cta'] = $this->resolveSectionCta($section['config']['secondary_cta'], $contextualCta);
            }
        }
        unset($section);

        return $sections;
    }

    /**
     * @param  array<string, mixed>  $cta
     * @param  array<string, mixed>  $contextualCta
     * @return array<string, mixed>
     */
    private function resolveSectionCta(array $cta, array $contextualCta): array
    {
        $href = (string) ($cta['href'] ?? '');
        if ($href === '' || str_starts_with($href, '#')) {
            $cta['available'] = true;

            return $cta;
        }

        if ($href === '/contact' || str_starts_with($href, '/contact?')) {
            $resolved = $contextualCta;
            $resolved['label'] = (string) ($cta['label'] ?? $contextualCta['label']);
            if ($href === '/contact' && Route::has('public.contact.show')) {
                $resolved['href'] = '/contact';
                $resolved['intended_href'] = '/contact';
            }

            return $resolved;
        }

        if (str_starts_with($href, '/industries/')) {
            $cta['available'] = Route::has('public.industries.show');

            return $cta;
        }

        if ($href === self::CANONICAL_PATH || str_starts_with($href, self::CANONICAL_PATH.'#')) {
            $cta['available'] = true;

            return $cta;
        }

        $cta['available'] = $cta['available'] ?? true;

        return $cta;
    }

    /** @param list<array<string, mixed>> $sections */
    private function resolveSectionLimit(array $sections, string $sectionType, int $default): int
    {
        foreach ($sections as $section) {
            if (($section['section_type'] ?? null) === $sectionType && isset($section['config']['max_items']) && is_numeric($section['config']['max_items'])) {
                return max(1, min(12, (int) $section['config']['max_items']));
            }
        }

        return $default;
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

    /**
     * @param  array<string, mixed>|null  $pageSeo
     * @param  array<string, mixed>|null  $service
     * @param  array<string, mixed>  $defaultSeo
     * @return array<string, mixed>
     */
    private function buildPublicSeo(?array $pageSeo, ?array $service, array $defaultSeo): array
    {
        $resolved = $pageSeo ?? $defaultSeo;
        $base = rtrim(config()->string('site.canonical_url'), '/');

        $resolved['canonical'] = $base.self::CANONICAL_PATH;
        if (($resolved['og_image'] ?? null) === null && is_array($service['card_media'] ?? null)) {
            $resolved['og_image'] = $service['card_media'];
        }

        return $resolved;
    }

    /** @return array<string, mixed> */
    private function defaultSeo(string $title, string $description): array
    {
        $base = rtrim(config()->string('site.canonical_url'), '/');

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $base.self::CANONICAL_PATH,
            'og_title' => $title,
            'og_description' => $description,
            'og_image' => null,
            'robots_index' => false,
            'robots_follow' => false,
        ];
    }

    /**
     * @param  list<array{label: string, href: string, available: bool}>  $breadcrumbs
     * @param  array<string, mixed>  $seo
     * @param  list<array<string, mixed>>  $campaigns
     * @param  list<array<string, mixed>>  $faqs
     * @return list<array<string, mixed>>
     */
    private function buildJsonLd(array $breadcrumbs, array $seo, array $campaigns, array $faqs): array
    {
        $base = rtrim(config()->string('site.canonical_url'), '/');
        $crumbItems = [];
        foreach ($breadcrumbs as $idx => $crumb) {
            $crumbItems[] = [
                '@type' => 'ListItem',
                'position' => $idx + 1,
                'name' => $crumb['label'],
                'item' => $crumb['href'] === '/' ? $base.'/' : $base.$crumb['href'],
            ];
        }

        $serviceSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => 'Film & Entertainment Promotions',
            'serviceType' => 'Film & Entertainment Promotions',
            'description' => (string) ($seo['description'] ?? ''),
            'url' => (string) ($seo['canonical'] ?? $base.self::CANONICAL_PATH),
            'areaServed' => 'IN',
            'provider' => [
                '@type' => 'Organization',
                '@id' => $base.'/#organization',
                'name' => config()->string('app.name'),
                'url' => $base.'/',
            ],
        ];
        $ogSrc = is_array($seo['og_image'] ?? null) ? ($seo['og_image']['src'] ?? null) : null;
        if (is_string($ogSrc) && $ogSrc !== '') {
            $serviceSchema['image'] = str_starts_with($ogSrc, '/') ? $base.$ogSrc : $ogSrc;
        }

        $schemas = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => $crumbItems,
            ],
            $serviceSchema,
        ];

        if ($campaigns !== []) {
            $listItems = [];
            foreach ($campaigns as $idx => $campaign) {
                $item = [
                    '@type' => 'ListItem',
                    'position' => $idx + 1,
                    'name' => (string) ($campaign['film_title'] ?? $campaign['title'] ?? ''),
                ];
                if (! empty($campaign['portfolio_href'])) {
                    $item['url'] = $base.$campaign['portfolio_href'];
                }
                $listItems[] = $item;

                if (is_array($campaign['video'] ?? null) && ! empty($campaign['video']['title'])) {
                    $videoSchema = [
                        '@context' => 'https://schema.org',
                        '@type' => 'VideoObject',
                        'name' => (string) $campaign['video']['title'],
                        'description' => (string) ($campaign['short_description'] ?? $campaign['film_title'] ?? ''),
                    ];
                    if (! empty($campaign['video']['poster']['src'])) {
                        $videoSchema['thumbnailUrl'] = (string) $campaign['video']['poster']['src'];
                    }
                    if (($campaign['video']['source']['provider'] ?? null) === 'managed' && ! empty($campaign['video']['source']['src'])) {
                        $videoSchema['contentUrl'] = (string) $campaign['video']['source']['src'];
                    } elseif (! empty($campaign['video']['source']['url'])) {
                        $videoSchema['embedUrl'] = (string) $campaign['video']['source']['url'];
                    }
                    $schemas[] = $videoSchema;
                }
            }

            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'ItemList',
                'itemListElement' => $listItems,
            ];
        }

        if ($faqs !== []) {
            $faqEntities = [];
            foreach ($faqs as $faq) {
                $faqEntities[] = [
                    '@type' => 'Question',
                    'name' => (string) ($faq['question'] ?? ''),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $this->flattenAstText(is_array($faq['answer_nodes'] ?? null) ? $faq['answer_nodes'] : []),
                    ],
                ];
            }
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $faqEntities,
            ];
        }

        return $schemas;
    }

    /** @param array<mixed> $nodes */
    private function flattenAstText(array $nodes): string
    {
        $parts = [];
        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }
            if (is_string($node['text'] ?? null)) {
                $parts[] = $node['text'];
            }
            if (is_array($node['children'] ?? null)) {
                $parts[] = $this->flattenAstText($node['children']);
            }
        }

        return trim(preg_replace('/\s+/', ' ', implode(' ', $parts)) ?? '');
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return list<array<string, mixed>>
     */
    private function projectAdminSections(array $snapshot, Admin $admin): array
    {
        $sections = is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : [];
        $projected = [];

        foreach ($sections as $section) {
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

            $blocks = [];
            if (is_array($section['reusable_block_ids'] ?? null) && $section['reusable_block_ids'] !== []) {
                $blocks = ReusableBlock::query()
                    ->whereKey($section['reusable_block_ids'])
                    ->get()
                    ->map(fn (ReusableBlock $b): array => [
                        'block_key' => $b->block_key,
                        'block_type' => $b->block_type->value,
                        'heading' => $b->heading,
                        'body_nodes' => $this->richText->toAst($b->body),
                        'content' => $b->content,
                    ])->values()->all();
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

    /** @return array<string, mixed>|null */
    private function resolvePreviewFilmService(Admin $admin): ?array
    {
        $published = $this->resolvePublicFilmService();
        if ($published !== null) {
            return $published;
        }

        $service = Service::query()->where('slug', self::SERVICE_SLUG)->with(['mediaAssignments.mediaAsset.media'])->first();
        if (! $service instanceof Service) {
            return null;
        }

        $cardAssignment = $service->mediaAssignments->firstWhere('collection_key.value', 'card') ?? $service->mediaAssignments->first();

        return [
            'id' => $service->id,
            'name' => $service->name,
            'slug' => $service->slug,
            'short_description' => $service->short_description,
            'icon_key' => $service->icon_key,
            'destination_type' => $service->destination_type->value,
            'href' => self::CANONICAL_PATH,
            'is_featured' => $service->is_featured,
            'available' => true,
            'card_media' => ($cardAssignment !== null && $cardAssignment->mediaAsset !== null && $this->media->canAdminAccessAsset($admin, $cardAssignment->mediaAsset))
                ? $this->contentResolver->resolveAdminPreviewMediaDescriptor($cardAssignment->mediaAsset)
                : null,
        ];
    }

    /** @return array<string, mixed>|null */
    private function resolvePreviewFilmIndustry(Admin $admin): ?array
    {
        $published = $this->resolvePublicFilmIndustry();
        if ($published !== null) {
            return $published;
        }

        $industry = Industry::query()->where('slug', self::INDUSTRY_SLUG)->with(['mediaAssignments.mediaAsset.media'])->first();
        if (! $industry instanceof Industry) {
            return null;
        }

        $cardAssignment = $industry->mediaAssignments->firstWhere('collection_key.value', 'card') ?? $industry->mediaAssignments->first();

        return [
            'id' => $industry->id,
            'name' => $industry->name,
            'slug' => $industry->slug,
            'short_description' => $industry->short_description,
            'icon_key' => $industry->icon_key,
            'href' => '/industries/'.$industry->slug,
            'is_featured' => $industry->is_featured,
            'available' => Route::has('public.industries.show'),
            'card_media' => ($cardAssignment !== null && $cardAssignment->mediaAsset !== null && $this->media->canAdminAccessAsset($admin, $cardAssignment->mediaAsset))
                ? $this->contentResolver->resolveAdminPreviewMediaDescriptor($cardAssignment->mediaAsset)
                : null,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function resolvePreviewRelatedServices(Admin $admin): array
    {
        $published = $this->resolveRelatedServices();
        if ($published !== []) {
            return $published;
        }

        return array_values(Service::query()
            ->where('slug', '!=', self::SERVICE_SLUG)
            ->ordered()
            ->with(['mediaAssignments.mediaAsset.media'])
            ->get()
            ->map(function (Service $service) use ($admin): array {
                $cardAssignment = $service->mediaAssignments->firstWhere('collection_key.value', 'card') ?? $service->mediaAssignments->first();

                return [
                    'id' => $service->id,
                    'name' => $service->name,
                    'slug' => $service->slug,
                    'short_description' => $service->short_description,
                    'icon_key' => $service->icon_key,
                    'destination_type' => $service->destination_type->value,
                    'href' => '/services/'.$service->slug,
                    'is_featured' => $service->is_featured,
                    'available' => true,
                    'card_media' => ($cardAssignment !== null && $cardAssignment->mediaAsset !== null && $this->media->canAdminAccessAsset($admin, $cardAssignment->mediaAsset))
                        ? $this->contentResolver->resolveAdminPreviewMediaDescriptor($cardAssignment->mediaAsset)
                        : null,
                ];
            })
            ->all());
    }

    /**
     * @param  list<int>  $faqIds
     * @return list<array<string, mixed>>
     */
    private function resolvePreviewFaqs(array $faqIds): array
    {
        $query = $faqIds !== []
            ? Faq::query()->whereKey($faqIds)
            : Faq::query()->whereHas('faqCategory', fn (Builder $q) => $q->where('slug', 'film-promotions'));

        return array_values($query->ordered()->get()->map(fn (Faq $faq): array => [
            'id' => $faq->id,
            'question' => $faq->question,
            'answer_nodes' => $this->richText->toAst($faq->answer),
        ])->all());
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $media
     * @param  list<array<string, mixed>>  $activities
     * @param  array<string, mixed>|null  $fallbackPoster
     * @return array<string, mixed>|null
     */
    private function resolvePreviewCampaignVideo(array $media, array $activities, ?array $fallbackPoster, string $filmTitle): ?array
    {
        $poster = $media['thumbnail'][0] ?? $media['poster'][0] ?? $fallbackPoster;
        $videoAsset = $media['video'][0] ?? null;

        if (is_array($videoAsset) && ! empty($videoAsset['src'])) {
            $mime = (string) ($videoAsset['mime_type'] ?? '');
            if ($mime === '' || str_starts_with($mime, 'video/')) {
                return [
                    'title' => ($videoAsset['alt'] ?? '') !== '' ? (string) $videoAsset['alt'] : $filmTitle.' — Campaign Film',
                    'caption' => $videoAsset['caption'] ?? null,
                    'source' => [
                        'provider' => 'managed',
                        'src' => (string) $videoAsset['src'],
                        'mimeType' => $mime !== '' ? $mime : 'video/mp4',
                    ],
                    'poster' => $poster,
                ];
            }
        }

        foreach ($activities as $activity) {
            if (! in_array($activity['activity_type'] ?? '', [ActivityType::TrailerPromotion->value, ActivityType::TeaserPromotion->value], true)) {
                continue;
            }
            $url = (string) ($activity['external_url'] ?? '');
            if (! PublicContentResolver::isApprovedVideoUrl($url)) {
                continue;
            }
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));

            return [
                'title' => (string) ($activity['title'] ?? $filmTitle.' — Official Promo'),
                'caption' => $activity['description'] ?? null,
                'source' => [
                    'provider' => str_contains($host, 'vimeo') ? 'vimeo' : 'youtube',
                    'url' => $url,
                ],
                'poster' => $poster,
            ];
        }

        return null;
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
     * @param  list<array{label: string, href: string, available: bool}>  $breadcrumbs
     * @param  array<string, mixed>  $seo
     * @param  array<string, mixed>  $contextualCta
     * @return array<string, mixed>
     */
    private function emptyPayload(array $breadcrumbs, array $seo, array $contextualCta): array
    {
        return [
            'is_published' => false,
            'is_preview' => false,
            'has_hero' => false,
            'page' => null,
            'breadcrumbs' => $breadcrumbs,
            'service' => null,
            'film_industry' => null,
            'sections' => [],
            'related_services' => [],
            'featured_campaigns' => [],
            'collaborations' => [],
            'media_coverage' => [],
            'related_projects' => [],
            'faqs' => [],
            'contextual_cta' => $contextualCta,
            'seo' => $seo,
            'json_ld' => $this->buildJsonLd($breadcrumbs, $seo, [], []),
        ];
    }
}
