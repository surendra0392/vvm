<?php

namespace App\Services\PublicContent;

use App\Enums\ActivityType;
use App\Enums\AssetStatus;
use App\Enums\Confidentiality;
use App\Enums\PublicationStatus;
use App\Enums\ServiceDestination;
use App\Enums\WorkStatus;
use App\Models\CaseStudy;
use App\Models\Client;
use App\Models\Faq;
use App\Models\FilmCampaign;
use App\Models\FilmCampaignActivity;
use App\Models\FilmCampaignMetric;
use App\Models\Industry;
use App\Models\MediaAsset;
use App\Models\MediaAssignment;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Partner;
use App\Models\PortfolioCategory;
use App\Models\PortfolioProject;
use App\Models\ProjectMetric;
use App\Models\ReusableBlock;
use App\Models\SeoMetadata;
use App\Models\Service;
use App\Models\Testimonial;
use App\Services\RichText\RichTextSanitizer;
use App\Services\Seo\SeoMetadataResolver;
use App\Support\SafeDestination;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Authoritative public content resolver layer for Phases 09J–09O.
 *
 * Guarantees:
 * - Reads immutable published revision snapshots whenever present (working draft isolation).
 * - Enforces LIVE privacy, confidentiality, approval, metric verification, and media visibility overrides.
 * - Serializes strictly through explicit public DTO arrays (never raw Eloquent models or admin data).
 */
final class PublicContentResolver
{
    public function __construct(
        private readonly RichTextSanitizer $richText,
        private readonly SeoMetadataResolver $seoResolver,
    ) {}

    /** @return array<string, mixed>|null */
    public function resolvePage(string $slug): ?array
    {
        /** @var Page|null $page */
        $page = Page::query()
            ->published()
            ->where('slug', $slug)
            ->with(['publishedRevision', 'seo.ogImageMediaAsset.media', 'seo.twitterImageMediaAsset.media'])
            ->first();

        if ($page === null) {
            return null;
        }

        $snapshot = $page->publishedRevision?->snapshot;
        if (is_array($snapshot) && ($snapshot['schema_version'] ?? 1) >= 2) {
            return $this->projectPageFromSnapshot($page, $snapshot);
        }

        $page->loadMissing([
            'sections.items.mediaAssignments.mediaAsset.media',
            'sections.reusableBlocks.publishedRevision',
            'sections.mediaAssignments.mediaAsset.media',
            'mediaAssignments.mediaAsset.media',
            'faqAssignments.faq',
            'testimonialAssignments.testimonial',
        ]);

        return [
            'id' => $page->id,
            'title' => $page->title,
            'slug' => $page->slug,
            'page_type' => $page->page_type->value,
            'template_key' => $page->template_key,
            'excerpt' => $page->excerpt,
            'published_at' => $page->published_at?->utc()->toIso8601String(),
            'sections' => $page->sections
                ->where('is_enabled', true)
                ->values()
                ->map(fn ($s): array => $this->projectLiveSection($s))
                ->all(),
            'media' => $this->projectMediaAssignmentMap($page->mediaAssignments),
            'faqs' => $this->resolveAssignedFaqs($page->faqAssignments->pluck('faq_id')->all()),
            'testimonials' => $this->resolveAssignedTestimonials($page->testimonialAssignments->pluck('testimonial_id')->all()),
            'seo' => $this->projectSeo($page->seo, $page->title, $page->excerpt, $this->canonicalForPage($page), $this->templateKeyForPage($page)),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function resolveServices(): array
    {
        $services = Service::query()
            ->published()
            ->ordered()
            ->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])
            ->get();

        $preloaded = $this->preloadMediaFromEntities($services);

        return array_values($services
            ->map(fn (Service $service): array => $this->projectServiceSummary($service, $preloaded))
            ->all());
    }

    /** @return array<string, mixed>|null */
    public function resolveService(string $slug): ?array
    {
        /** @var Service|null $service */
        $service = Service::query()
            ->published()
            ->where('slug', $slug)
            ->with(['publishedRevision', 'sections.items.mediaAssignments.mediaAsset.media', 'sections.reusableBlocks.publishedRevision', 'sections.mediaAssignments.mediaAsset.media', 'mediaAssignments.mediaAsset.media', 'industries', 'relatedServices', 'faqAssignments.faq', 'portfolioProjects', 'seo.ogImageMediaAsset.media', 'seo.twitterImageMediaAsset.media'])
            ->first();

        if ($service === null) {
            return null;
        }

        // Film & Entertainment Promotions resolves canonically to /film-promotions, never a duplicate service detail.
        if ($service->destination_type === ServiceDestination::DedicatedPage) {
            return [
                'redirect_to' => $service->destination_url ?? '/film-promotions',
                'canonical_path' => $service->destination_url ?? '/film-promotions',
                'summary' => $this->projectServiceSummary($service),
            ];
        }

        $snapshot = $service->publishedRevision?->snapshot;
        $hasV2Snapshot = is_array($snapshot) && ($snapshot['schema_version'] ?? 1) >= 2;
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = $hasV2Snapshot && is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];
        $seoSnap = $hasV2Snapshot && is_array($snapshot['seo'] ?? null) ? $snapshot['seo'] : null;

        if ($hasV2Snapshot && array_key_exists('industry_ids', $rels)) {
            $industryIds = array_values(array_unique(array_map('intval', is_array($rels['industry_ids']) ? $rels['industry_ids'] : [])));
            $publishedIndustries = $industryIds !== []
                ? Industry::query()->published()->whereKey($industryIds)->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])->get()->keyBy('id')
                : collect();
            $industries = collect($industryIds)
                ->map(fn (int $id) => $publishedIndustries->get($id))
                ->filter(fn (mixed $item): bool => $item instanceof Industry)
                ->map(fn (Industry $i): array => $this->projectIndustrySummary($i))
                ->values()
                ->all();
        } else {
            $industries = $service->industries()->published()->ordered()->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])->get()
                ->map(fn (Industry $i): array => $this->projectIndustrySummary($i))->values()->all();
        }

        if ($hasV2Snapshot && array_key_exists('related_service_ids', $rels)) {
            $relatedIds = array_values(array_filter(array_unique(array_map('intval', is_array($rels['related_service_ids']) ? $rels['related_service_ids'] : [])), fn (int $id): bool => $id !== $service->id));
            $publishedRelated = $relatedIds !== []
                ? Service::query()->published()->whereKey($relatedIds)->whereKeyNot($service->id)->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])->get()->keyBy('id')
                : collect();
            $relatedServices = collect($relatedIds)
                ->map(fn (int $id) => $publishedRelated->get($id))
                ->filter(fn (mixed $item): bool => $item instanceof Service)
                ->map(fn (Service $s): array => $this->projectServiceSummary($s))
                ->values()
                ->all();
        } else {
            $relatedServices = $service->relatedServices()->published()->whereKeyNot($service->id)->ordered()->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])->get()
                ->map(fn (Service $s): array => $this->projectServiceSummary($s))->values()->all();
        }

        $faqIds = $hasV2Snapshot && array_key_exists('faq_ids', $rels)
            ? (is_array($rels['faq_ids']) ? $rels['faq_ids'] : [])
            : $service->faqAssignments->pluck('faq_id')->all();

        $serviceName = (string) ($attrs['name'] ?? $service->name);
        $shortDesc = isset($attrs['short_description']) && is_string($attrs['short_description'])
            ? $attrs['short_description']
            : $service->short_description;

        return [
            'id' => $service->id,
            'name' => $serviceName,
            'slug' => $service->slug,
            'eyebrow' => $attrs['eyebrow'] ?? $service->eyebrow,
            'hero_heading' => $attrs['hero_heading'] ?? $service->hero_heading,
            'hero_description' => $attrs['hero_description'] ?? $service->hero_description,
            'short_description' => $shortDesc,
            'introduction' => $attrs['introduction'] ?? $service->introduction,
            'description_nodes' => $this->richText->toAst((string) ($attrs['description'] ?? $service->description ?? '')),
            'icon_key' => $attrs['icon_key'] ?? $service->icon_key,
            'template_key' => $attrs['template_key'] ?? $service->template_key,
            'canonical_path' => '/services/'.$service->slug,
            'is_featured' => (bool) ($attrs['is_featured'] ?? $service->is_featured),
            'media' => $this->resolveSnapshotOrLiveMedia($snapshot, $service->mediaAssignments),
            'sections' => $this->resolveSnapshotOrLiveSections($snapshot, $service->sections),
            'industries' => $industries,
            'related_services' => $relatedServices,
            'portfolio_projects' => $service->portfolioProjects()->published()->ordered()->with(['publishedRevision', 'categories', 'client', 'services', 'caseStudy', 'mediaAssignments.mediaAsset.media'])->get()->map(fn (PortfolioProject $p): array => $this->projectPortfolioSummary($p))->values()->all(),
            'faqs' => $this->resolveAssignedFaqs($faqIds),
            'seo' => $this->projectSeoFromSnapshot($seoSnap, $service->seo, $serviceName, $shortDesc, '/services/'.$service->slug, 'service'),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function resolveIndustries(): array
    {
        $industries = Industry::query()
            ->published()
            ->ordered()
            ->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])
            ->get();

        $preloaded = $this->preloadMediaFromEntities($industries);

        return array_values($industries
            ->map(fn (Industry $industry): array => $this->projectIndustrySummary($industry, $preloaded))
            ->all());
    }

    /** @return array<string, mixed>|null */
    public function resolveIndustry(string $slug): ?array
    {
        /** @var Industry|null $industry */
        $industry = Industry::query()
            ->published()
            ->where('slug', $slug)
            ->with(['publishedRevision', 'sections.items.mediaAssignments.mediaAsset.media', 'sections.reusableBlocks.publishedRevision', 'sections.mediaAssignments.mediaAsset.media', 'mediaAssignments.mediaAsset.media', 'services', 'portfolioProjects', 'faqAssignments.faq', 'seo.ogImageMediaAsset.media', 'seo.twitterImageMediaAsset.media'])
            ->first();

        if ($industry === null) {
            return null;
        }

        $snapshot = $industry->publishedRevision?->snapshot;
        $hasV2Snapshot = is_array($snapshot) && ($snapshot['schema_version'] ?? 1) >= 2;
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = $hasV2Snapshot && is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];
        $seoSnap = $hasV2Snapshot && is_array($snapshot['seo'] ?? null) ? $snapshot['seo'] : null;

        if ($hasV2Snapshot && array_key_exists('service_ids', $rels)) {
            $serviceIds = array_values(array_unique(array_map('intval', is_array($rels['service_ids']) ? $rels['service_ids'] : [])));
            $publishedServices = $serviceIds !== []
                ? Service::query()->published()->whereKey($serviceIds)->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])->get()->keyBy('id')
                : collect();
            $services = collect($serviceIds)
                ->map(fn (int $id) => $publishedServices->get($id))
                ->filter(fn (mixed $item): bool => $item instanceof Service)
                ->map(fn (Service $s): array => $this->projectServiceSummary($s))
                ->values()
                ->all();
        } else {
            $services = $industry->services()->published()->ordered()->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])->get()
                ->map(fn (Service $s): array => $this->projectServiceSummary($s))->values()->all();
        }

        $faqIds = $hasV2Snapshot && array_key_exists('faq_ids', $rels)
            ? (is_array($rels['faq_ids']) ? $rels['faq_ids'] : [])
            : $industry->faqAssignments->pluck('faq_id')->all();

        $industryName = (string) ($attrs['name'] ?? $industry->name);
        $shortDesc = isset($attrs['short_description']) && is_string($attrs['short_description'])
            ? $attrs['short_description']
            : $industry->short_description;

        return [
            'id' => $industry->id,
            'name' => $industryName,
            'slug' => $industry->slug,
            'eyebrow' => $attrs['eyebrow'] ?? $industry->eyebrow,
            'hero_heading' => $attrs['hero_heading'] ?? $industry->hero_heading,
            'hero_description' => $attrs['hero_description'] ?? $industry->hero_description,
            'short_description' => $shortDesc,
            'introduction' => $attrs['introduction'] ?? $industry->introduction,
            'description_nodes' => $this->richText->toAst((string) ($attrs['description'] ?? $industry->description ?? '')),
            'icon_key' => $attrs['icon_key'] ?? $industry->icon_key,
            'template_key' => $attrs['template_key'] ?? $industry->template_key,
            'canonical_path' => '/industries/'.$industry->slug,
            'is_featured' => (bool) ($attrs['is_featured'] ?? $industry->is_featured),
            'media' => $this->resolveSnapshotOrLiveMedia($snapshot, $industry->mediaAssignments),
            'sections' => $this->resolveSnapshotOrLiveSections($snapshot, $industry->sections),
            'services' => $services,
            'portfolio_projects' => $industry->portfolioProjects()->published()->ordered()->with(['publishedRevision', 'categories', 'client', 'services', 'caseStudy', 'mediaAssignments.mediaAsset.media'])->get()->map(fn (PortfolioProject $p): array => $this->projectPortfolioSummary($p))->values()->all(),
            'faqs' => $this->resolveAssignedFaqs($faqIds),
            'seo' => $this->projectSeoFromSnapshot($seoSnap, $industry->seo, $industryName, $shortDesc, '/industries/'.$industry->slug, 'industry'),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function resolvePortfolioProjects(): array
    {
        return array_values(PortfolioProject::query()
            ->published()
            ->ordered()
            ->with(['publishedRevision', 'categories', 'client', 'services', 'caseStudy', 'mediaAssignments.mediaAsset.media'])
            ->get()
            ->map(fn (PortfolioProject $project): array => $this->projectPortfolioSummary($project))
            ->all());
    }

    /** @return array<string, mixed>|null */
    public function resolvePortfolioProject(string $slug): ?array
    {
        /** @var PortfolioProject|null $project */
        $project = PortfolioProject::query()
            ->published()
            ->where('slug', $slug)
            ->with([
                'publishedRevision',
                'categories',
                'services',
                'industries',
                'client.industry',
                'client.mediaAssignments.mediaAsset.media',
                'caseStudy.publishedRevision',
                'caseStudy.sections.items.mediaAssignments.mediaAsset.media',
                'caseStudy.sections.reusableBlocks.publishedRevision',
                'caseStudy.sections.mediaAssignments.mediaAsset.media',
                'caseStudy.mediaAssignments.mediaAsset.media',
                'mediaAssignments.mediaAsset.media',
                'seo.ogImageMediaAsset.media',
                'seo.twitterImageMediaAsset.media',
            ])
            ->first();

        // Live privacy override check!
        if ($project === null || $project->is_demo || $project->confidentiality_level !== Confidentiality::Public) {
            return null;
        }

        $snapshot = $project->publishedRevision?->snapshot;
        $hasV2Snapshot = is_array($snapshot) && ($snapshot['schema_version'] ?? 1) >= 2;
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = $hasV2Snapshot && is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];
        $seoSnap = $hasV2Snapshot && is_array($snapshot['seo'] ?? null) ? $snapshot['seo'] : null;

        $approvedClient = null;
        $clientName = null;
        if ($project->client !== null && $project->client->status->value === 'active' && $project->client->is_public && $project->client->logo_publication_approved_at !== null && ! $project->client->logo_publication_approved_at->isFuture()) {
            $clientName = $project->client->name;
            $approvedClient = [
                'name' => $project->client->name,
                'slug' => $project->client->slug,
                'website_url' => $project->client->website_url && SafeDestination::external($project->client->website_url) ? $project->client->website_url : null,
                'industry' => ($project->client->industry !== null && $project->client->industry->status === PublicationStatus::Published) ? $project->client->industry->name : null,
                'logo' => $this->projectMediaAssignmentMap($project->client->mediaAssignments)['logo'][0] ?? null,
            ];
        } elseif (! empty($attrs['display_client_name'] ?? $project->display_client_name)) {
            $clientName = (string) ($attrs['display_client_name'] ?? $project->display_client_name);
        }

        $caseStudy = null;
        if ($project->caseStudy instanceof CaseStudy && $project->caseStudy->status === PublicationStatus::Published
            && $project->caseStudy->published_at !== null && ! $project->caseStudy->published_at->isFuture()) {
            $csSnap = $project->caseStudy->publishedRevision?->snapshot;
            $csAttrs = is_array($csSnap['attributes'] ?? null) ? $csSnap['attributes'] : [];
            $caseStudy = [
                'challenge_nodes' => $this->richText->toAst((string) ($csAttrs['challenge'] ?? $project->caseStudy->challenge ?? '')),
                'objectives_nodes' => $this->richText->toAst((string) ($csAttrs['objectives'] ?? $project->caseStudy->objectives ?? '')),
                'strategy_nodes' => $this->richText->toAst((string) ($csAttrs['strategy'] ?? $project->caseStudy->strategy ?? '')),
                'execution_nodes' => $this->richText->toAst((string) ($csAttrs['execution'] ?? $project->caseStudy->execution ?? '')),
                'outcomes_nodes' => $this->richText->toAst((string) ($csAttrs['outcomes'] ?? $project->caseStudy->outcomes ?? '')),
                'conclusion_nodes' => $this->richText->toAst((string) ($csAttrs['conclusion'] ?? $project->caseStudy->conclusion ?? '')),
                'sections' => $this->resolveSnapshotOrLiveSections(is_array($csSnap) ? $csSnap : null, $project->caseStudy->sections),
                'media' => $this->resolveSnapshotOrLiveMedia(is_array($csSnap) ? $csSnap : null, $project->caseStudy->mediaAssignments),
            ];
        }

        $verifiedMetrics = ProjectMetric::query()
            ->publiclyVisible()
            ->where('portfolio_project_id', $project->id)
            ->ordered()
            ->get()
            ->map(fn (ProjectMetric $m): array => [
                'label' => $m->label,
                'display_value' => $m->display_value ?? ($m->numeric_value !== null ? rtrim(rtrim((string) $m->numeric_value, '0'), '.') : null),
                'unit' => $m->unit,
                'measurement_period' => $m->measurement_period,
            ])
            ->values()
            ->all();

        $categories = $this->resolveProjectCategories($project, $hasV2Snapshot, $rels);
        $services = $this->resolveProjectServices($project, $hasV2Snapshot, $rels);
        $industries = $this->resolveProjectIndustries($project, $hasV2Snapshot, $rels);

        $testimonials = array_values(Testimonial::query()
            ->publiclyVisible()
            ->where('portfolio_project_id', $project->id)
            ->ordered()
            ->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])
            ->get()
            ->map(fn (Testimonial $t): array => $this->projectTestimonial($t))
            ->all());

        $filmCampaigns = array_values(FilmCampaign::query()
            ->published()
            ->where('portfolio_project_id', $project->id)
            ->ordered()
            ->with(['publishedRevision', 'mediaAssignments.mediaAsset.media', 'stages'])
            ->get()
            ->map(function (FilmCampaign $campaign): array {
                $cSnap = $campaign->publishedRevision?->snapshot;
                $cAttrs = is_array($cSnap['attributes'] ?? null) ? $cSnap['attributes'] : [];
                $cMedia = $this->resolveSnapshotOrLiveMedia(is_array($cSnap) ? $cSnap : null, $campaign->mediaAssignments);
                $plainOverview = trim(strip_tags((string) ($cAttrs['campaign_overview'] ?? $campaign->campaign_overview ?? '')));
                $activeStage = $campaign->stages->firstWhere('status', WorkStatus::InProgress) ?? $campaign->stages->first();

                return [
                    'id' => $campaign->id,
                    'title' => (string) ($cAttrs['title'] ?? $campaign->title),
                    'slug' => $campaign->slug,
                    'film_title' => (string) ($cAttrs['film_title'] ?? $campaign->film_title),
                    'language' => $cAttrs['language'] ?? $campaign->language,
                    'genre' => $cAttrs['genre'] ?? $campaign->genre,
                    'release_date' => $campaign->release_date?->toDateString(),
                    'stage_label' => $activeStage?->title,
                    'short_description' => $plainOverview !== '' ? Str::limit($plainOverview, 150) : null,
                    'href' => '/film-promotions',
                    'available' => Route::has('public.film-promotions'),
                    'is_featured' => (bool) ($cAttrs['is_featured'] ?? $campaign->is_featured),
                    'poster_media' => $cMedia['poster'][0] ?? $cMedia['featured'][0] ?? null,
                    'banner_media' => $cMedia['hero'][0] ?? $cMedia['featured'][0] ?? null,
                ];
            })
            ->all());

        $title = (string) ($attrs['title'] ?? $project->title);
        $shortDesc = isset($attrs['short_description']) && is_string($attrs['short_description'])
            ? $attrs['short_description']
            : $project->short_description;

        return [
            'id' => $project->id,
            'title' => $title,
            'slug' => $project->slug,
            'canonical_path' => '/portfolio/'.$project->slug,
            'client_name' => $clientName,
            'client' => $approvedClient,
            'project_type' => (string) ($attrs['project_type'] ?? $project->project_type),
            'location' => $attrs['location'] ?? $project->location,
            'project_date' => $project->project_date?->toDateString(),
            'started_at' => $project->started_at?->toDateString(),
            'completed_at' => $project->completed_at?->toDateString(),
            'year' => $project->completed_at?->format('Y') ?? $project->project_date?->format('Y'),
            'short_description' => $shortDesc,
            'overview_nodes' => $this->richText->toAst((string) ($attrs['overview'] ?? $project->overview ?? '')),
            'external_project_url' => ($url = ($attrs['external_project_url'] ?? $project->external_project_url)) && SafeDestination::external((string) $url) ? (string) $url : null,
            'is_featured' => (bool) ($attrs['is_featured'] ?? $project->is_featured),
            'categories' => $categories,
            'services' => $services,
            'industries' => $industries,
            'media' => $this->resolveSnapshotOrLiveMedia($snapshot, $project->mediaAssignments),
            'metrics' => $verifiedMetrics,
            'case_study' => $caseStudy,
            'testimonials' => $testimonials,
            'film_campaigns' => $filmCampaigns,
            'seo' => $this->projectSeoFromSnapshot($seoSnap, $project->seo, $title, $shortDesc, '/portfolio/'.$project->slug, 'portfolio'),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function resolveFilmCampaigns(): array
    {
        return array_values(FilmCampaign::query()
            ->published()
            ->orderByDesc('is_featured')
            ->ordered()
            ->orderByDesc('id')
            ->with([
                'publishedRevision',
                'mediaAssignments.mediaAsset.media',
                'stages',
                'services.publishedRevision',
                'services.mediaAssignments.mediaAsset.media',
                'client.industry',
                'client.mediaAssignments.mediaAsset.media',
                'portfolioProject.caseStudy',
            ])
            ->get()
            ->map(fn (FilmCampaign $campaign): array => $this->projectFilmCampaign($campaign))
            ->values()
            ->all());
    }

    /** @return array<string, mixed> */
    public function projectFilmCampaign(FilmCampaign $campaign): array
    {
        $snapshot = $campaign->publishedRevision?->snapshot;
        $hasV2Snapshot = is_array($snapshot) && ($snapshot['schema_version'] ?? 1) >= 2;
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = $hasV2Snapshot && is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];

        // Never leak internal operational fields like distribution_notes, commercial deals, or private activities!
        $publicActivitiesCollection = FilmCampaignActivity::query()
            ->publiclyVisible()
            ->where('film_campaign_id', $campaign->id)
            ->ordered()
            ->with(['stage:id,stage_type,title', 'mediaAssignments.mediaAsset.media'])
            ->get();

        $publicActivities = $publicActivitiesCollection
            ->map(fn (FilmCampaignActivity $a): array => [
                'id' => $a->id,
                'title' => $a->title,
                'activity_type' => $a->activity_type->value,
                'stage_type' => $a->stage?->stage_type->value,
                'stage_title' => $a->stage?->title,
                'description' => $a->description,
                'external_url' => $a->external_url && SafeDestination::external($a->external_url) ? $a->external_url : null,
            ])
            ->values()
            ->all();

        $collaborations = $publicActivitiesCollection
            ->filter(fn (FilmCampaignActivity $a): bool => in_array($a->activity_type, [
                ActivityType::InfluencerCollaboration,
                ActivityType::CelebrityCollaboration,
            ], true))
            ->map(function (FilmCampaignActivity $a) use ($campaign, $attrs): array {
                $aMedia = $this->projectMediaAssignmentMap($a->mediaAssignments);

                return [
                    'id' => $a->id,
                    'title' => $a->title,
                    'role' => $a->activity_type === ActivityType::CelebrityCollaboration
                        ? 'Celebrity Collaboration'
                        : 'Influencer Collaboration',
                    'activity_type' => $a->activity_type->value,
                    'film_title' => (string) ($attrs['film_title'] ?? $campaign->film_title),
                    'campaign_slug' => $campaign->slug,
                    'description' => $a->description,
                    'external_url' => $a->external_url && SafeDestination::external($a->external_url) ? $a->external_url : null,
                    'portrait_media' => $aMedia['avatar'][0] ?? $aMedia['featured'][0] ?? $aMedia['thumbnail'][0] ?? null,
                ];
            })
            ->values()
            ->all();

        $mediaCoverage = $publicActivitiesCollection
            ->filter(fn (FilmCampaignActivity $a): bool => in_array($a->activity_type, [
                ActivityType::PressMeet,
                ActivityType::MediaInterview,
                ActivityType::PremiereEvent,
            ], true))
            ->map(function (FilmCampaignActivity $a) use ($campaign, $attrs): array {
                $aMedia = $this->projectMediaAssignmentMap($a->mediaAssignments);

                return [
                    'id' => $a->id,
                    'title' => $a->title,
                    'coverage_type' => $a->activity_type->value,
                    'coverage_kind' => $a->activity_type === ActivityType::MediaInterview
                        ? 'Media Interview'
                        : ($a->activity_type === ActivityType::PremiereEvent ? 'Promotional Event Coverage' : 'Press Coverage'),
                    'film_title' => (string) ($attrs['film_title'] ?? $campaign->film_title),
                    'campaign_slug' => $campaign->slug,
                    'description' => $a->description,
                    'published_date' => ($a->completed_at ?? $a->scheduled_at)?->toDateString(),
                    'external_url' => $a->external_url && SafeDestination::external($a->external_url) ? $a->external_url : null,
                    'thumbnail' => $aMedia['thumbnail'][0] ?? $aMedia['press'][0] ?? $aMedia['featured'][0] ?? null,
                ];
            })
            ->values()
            ->all();

        $verifiedMetrics = FilmCampaignMetric::query()
            ->publiclyVisible()
            ->where('film_campaign_id', $campaign->id)
            ->ordered()
            ->get()
            ->map(fn (FilmCampaignMetric $m): array => [
                'id' => $m->id,
                'label' => $m->label,
                'display_value' => $m->display_value ?? ($m->numeric_value !== null ? rtrim(rtrim((string) $m->numeric_value, '0'), '.') : null),
                'unit' => $m->unit,
                'measurement_period' => $m->measurement_period,
            ])
            ->values()
            ->all();

        $media = $this->resolveSnapshotOrLiveMedia($snapshot, $campaign->mediaAssignments);
        $plainOverview = trim(strip_tags((string) ($attrs['campaign_overview'] ?? $campaign->campaign_overview ?? '')));
        $activeStage = $campaign->stages->firstWhere('status', WorkStatus::InProgress) ?? $campaign->stages->first();

        $approvedClient = null;
        $productionHouse = null;
        if ($campaign->client !== null) {
            if ($campaign->client->status->value === 'active'
                && $campaign->client->is_public
                && $campaign->client->logo_publication_approved_at !== null
                && ! $campaign->client->logo_publication_approved_at->isFuture()) {
                $approvedClient = [
                    'name' => $campaign->client->name,
                    'slug' => $campaign->client->slug,
                    'website_url' => $campaign->client->website_url && SafeDestination::external($campaign->client->website_url) ? $campaign->client->website_url : null,
                    'logo' => $this->projectMediaAssignmentMap($campaign->client->mediaAssignments)['logo'][0] ?? null,
                ];
                $rawHouse = $attrs['production_house'] ?? $campaign->production_house ?? $campaign->client->name;
                $productionHouse = is_string($rawHouse) && trim($rawHouse) !== '' ? trim($rawHouse) : null;
            }
        } elseif (is_string($attrs['production_house'] ?? $campaign->production_house) && trim((string) ($attrs['production_house'] ?? $campaign->production_house)) !== '') {
            $productionHouse = trim((string) ($attrs['production_house'] ?? $campaign->production_house));
        }

        $linkedProject = $campaign->portfolioProject;
        $portfolioSlug = null;
        $portfolioHref = null;
        $hasCaseStudy = false;
        if ($linkedProject instanceof PortfolioProject
            && ! $linkedProject->trashed()
            && ! $linkedProject->is_demo
            && $linkedProject->confidentiality_level === Confidentiality::Public
            && $linkedProject->status === PublicationStatus::Published
            && $linkedProject->published_at !== null
            && ! $linkedProject->published_at->isFuture()) {
            $portfolioSlug = $linkedProject->slug;
            $portfolioHref = '/portfolio/'.$linkedProject->slug;
            $hasCaseStudy = $linkedProject->caseStudy instanceof CaseStudy
                && $linkedProject->caseStudy->status === PublicationStatus::Published
                && $linkedProject->caseStudy->published_at !== null
                && ! $linkedProject->caseStudy->published_at->isFuture();
        }

        $gallery = [];
        $seenMedia = [];
        foreach (['gallery', 'press', 'artwork'] as $col) {
            foreach ($media[$col] ?? [] as $descriptor) {
                $id = (int) ($descriptor['id'] ?? 0);
                if ($id > 0 && isset($seenMedia[$id])) {
                    continue;
                }
                if ($id > 0) {
                    $seenMedia[$id] = true;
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
        $video = $this->resolveCampaignVideo($media, array_values($publicActivities), $posterMedia ?? $bannerMedia, (string) ($attrs['film_title'] ?? $campaign->film_title));

        return [
            'id' => $campaign->id,
            'title' => (string) ($attrs['title'] ?? $campaign->title),
            'slug' => $campaign->slug,
            'film_title' => (string) ($attrs['film_title'] ?? $campaign->film_title),
            'production_house' => $productionHouse,
            'client' => $approvedClient,
            'language' => $attrs['language'] ?? $campaign->language,
            'genre' => $attrs['genre'] ?? $campaign->genre,
            'release_date' => $campaign->release_date?->toDateString(),
            'stage_label' => $activeStage?->title,
            'short_description' => $plainOverview !== '' ? Str::limit($plainOverview, 150) : null,
            'href' => $portfolioHref ?? '/film-promotions',
            'portfolio_slug' => $portfolioSlug,
            'portfolio_href' => $portfolioHref,
            'has_case_study' => $hasCaseStudy,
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
            'public_activities' => $publicActivities,
            'metrics' => $verifiedMetrics,
            'services' => $this->resolveCampaignServices($campaign, $hasV2Snapshot, $rels),
        ];
    }

    /**
     * @param  array<string, list<array<string, mixed>>>  $media
     * @param  list<array<string, mixed>>  $publicActivities
     * @param  array<string, mixed>|null  $fallbackPoster
     * @return array<string, mixed>|null
     */
    private function resolveCampaignVideo(array $media, array $publicActivities, ?array $fallbackPoster, string $filmTitle): ?array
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

        foreach ($publicActivities as $activity) {
            if (! in_array($activity['activity_type'] ?? '', [ActivityType::TrailerPromotion->value, ActivityType::TeaserPromotion->value], true)) {
                continue;
            }
            $url = (string) ($activity['external_url'] ?? '');
            if (! self::isApprovedVideoUrl($url)) {
                continue;
            }
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            $provider = str_contains($host, 'vimeo') ? 'vimeo' : 'youtube';

            return [
                'title' => (string) ($activity['title'] ?? $filmTitle.' — Official Promo'),
                'caption' => $activity['description'] ?? null,
                'source' => [
                    'provider' => $provider,
                    'url' => $url,
                ],
                'poster' => $poster,
            ];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $rels
     * @return list<array<string, mixed>>
     */
    private function resolveCampaignServices(FilmCampaign $campaign, bool $hasV2Snapshot, array $rels): array
    {
        if ($hasV2Snapshot && array_key_exists('service_ids', $rels)) {
            $ids = array_values(array_unique(array_map('intval', is_array($rels['service_ids']) ? $rels['service_ids'] : [])));
            if ($ids === []) {
                return [];
            }

            $published = Service::query()->published()->whereKey($ids)->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])->get()->keyBy('id');
            $out = [];
            foreach ($ids as $id) {
                $item = $published->get($id);
                if ($item instanceof Service) {
                    $out[] = $this->projectServiceSummary($item);
                }
            }

            return $out;
        }

        $out = [];
        foreach ($campaign->services as $s) {
            if ($s->status === PublicationStatus::Published && $s->published_at !== null && ! $s->published_at->isFuture()) {
                $out[] = $this->projectServiceSummary($s);
            }
        }

        return $out;
    }

    /** @return array{clients: list<array<string, mixed>>, partners: list<array<string, mixed>>, testimonials: list<array<string, mixed>>} */
    public function resolveSocialProof(): array
    {
        $clients = Client::query()
            ->publiclyVisible()
            ->ordered()
            ->with(['mediaAssignments.mediaAsset.media'])
            ->get()
            ->map(fn (Client $c): array => [
                'name' => $c->name,
                'slug' => $c->slug,
                'website_url' => $c->website_url && SafeDestination::external($c->website_url) ? $c->website_url : null,
                'is_featured' => $c->is_featured,
                'logo' => $this->projectMediaAssignmentMap($c->mediaAssignments)['logo'][0] ?? null,
            ])
            ->values()
            ->all();

        $partners = Partner::query()
            ->publiclyVisible()
            ->ordered()
            ->with(['mediaAssignments.mediaAsset.media'])
            ->get()
            ->map(fn (Partner $p): array => [
                'name' => $p->name,
                'slug' => $p->slug,
                'partner_type' => $p->partner_type,
                'website_url' => $p->website_url && SafeDestination::external($p->website_url) ? $p->website_url : null,
                'is_featured' => $p->is_featured,
                'logo' => $this->projectMediaAssignmentMap($p->mediaAssignments)['logo'][0] ?? null,
            ])
            ->values()
            ->all();

        $testimonials = Testimonial::query()
            ->publiclyVisible()
            ->ordered()
            ->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])
            ->get()
            ->map(fn (Testimonial $t): array => $this->projectTestimonial($t))
            ->values()
            ->all();

        return [
            'clients' => array_values($clients),
            'partners' => array_values($partners),
            'testimonials' => array_values($testimonials),
        ];
    }

    /** @return array<string, mixed>|null */
    public function resolveMediaDescriptor(?MediaAsset $asset, ?string $altOverride = null, ?string $captionOverride = null): ?array
    {
        if ($asset === null || ! $asset->isPubliclyDeliverable()) {
            return null;
        }

        $src = $asset->publicUrl('hero') ?? $asset->publicUrl();
        if ($src === null) {
            return null;
        }

        $alt = $altOverride !== null && trim($altOverride) !== '' ? trim($altOverride) : ($asset->alt_text ?? '');
        $width = $asset->width;
        $height = $asset->height;
        $variants = $asset->publicVariants();

        $conversionMaxWidths = [
            'thumb' => 360,
            'card' => 960,
            'hero' => 1600,
        ];

        $srcset = [];
        $seenWidths = [];
        foreach ($conversionMaxWidths as $conversion => $maxWidth) {
            if (! isset($variants[$conversion])) {
                continue;
            }

            $computedWidth = $width !== null && $width > 0 ? min($width, $maxWidth) : $maxWidth;
            if (isset($seenWidths[$computedWidth])) {
                continue;
            }

            $seenWidths[$computedWidth] = true;
            $srcset[] = [
                'url' => $variants[$conversion],
                'width' => $computedWidth,
            ];
        }

        return [
            'id' => $asset->id,
            'src' => $src,
            'variants' => $variants,
            'srcset' => $srcset,
            'width' => $width,
            'height' => $height,
            'aspect_ratio' => ($width !== null && $height !== null && $height > 0) ? round($width / $height, 4) : null,
            'mime_type' => $asset->mime_type,
            'alt' => $alt,
            'is_decorative' => $alt === '',
            'caption' => $captionOverride ?? $asset->caption,
            'credit' => $asset->credit,
            'focal_point' => [
                'x' => $asset->focal_point_x !== null ? (float) $asset->focal_point_x : 0.5,
                'y' => $asset->focal_point_y !== null ? (float) $asset->focal_point_y : 0.5,
            ],
        ];
    }

    /**
     * Authorized Admin Preview descriptor for working-draft and private media inspection.
     * Caller MUST enforce `MediaService::canAdminAccessAsset()` before calling.
     *
     * @return array<string, mixed>|null
     */
    public function resolveAdminPreviewMediaDescriptor(?MediaAsset $asset, ?string $altOverride = null, ?string $captionOverride = null): ?array
    {
        if ($asset === null || $asset->trashed()) {
            return null;
        }

        if ($asset->isPubliclyDeliverable()) {
            return $this->resolveMediaDescriptor($asset, $altOverride, $captionOverride);
        }

        if ($asset->asset_status !== AssetStatus::Active) {
            return null;
        }

        $original = $asset->getFirstMedia('original');
        if ($original === null) {
            return null;
        }

        $alt = $altOverride !== null && trim($altOverride) !== '' ? trim($altOverride) : ($asset->alt_text ?? '');
        $width = $asset->width;
        $height = $asset->height;
        $baseRoute = '/admin/media/'.$asset->id.'/file';
        $variants = [];
        $srcset = [];
        $seenWidths = [];

        foreach (['thumb' => 360, 'card' => 960, 'hero' => 1600] as $conversion => $maxWidth) {
            if (! $original->hasGeneratedConversion($conversion)) {
                continue;
            }

            $url = $baseRoute.'?variant='.$conversion;
            $variants[$conversion] = $url;
            $computedWidth = $width !== null && $width > 0 ? min($width, $maxWidth) : $maxWidth;
            if (! isset($seenWidths[$computedWidth])) {
                $seenWidths[$computedWidth] = true;
                $srcset[] = ['url' => $url, 'width' => $computedWidth];
            }
        }

        $src = $variants['hero'] ?? $variants['card'] ?? $baseRoute;

        return [
            'id' => $asset->id,
            'src' => $src,
            'variants' => $variants,
            'srcset' => $srcset,
            'width' => $width,
            'height' => $height,
            'aspect_ratio' => ($width !== null && $height !== null && $height > 0) ? round($width / $height, 4) : null,
            'mime_type' => $asset->mime_type,
            'alt' => $alt,
            'is_decorative' => $alt === '',
            'caption' => $captionOverride ?? $asset->caption,
            'credit' => $asset->credit,
            'focal_point' => [
                'x' => $asset->focal_point_x !== null ? (float) $asset->focal_point_x : 0.5,
                'y' => $asset->focal_point_y !== null ? (float) $asset->focal_point_y : 0.5,
            ],
        ];
    }

    /**
     * Filter CMS section or item JSON configuration down to explicitly safe presentation options.
     *
     * @param  array<string, mixed>|null  $config
     * @return array<string, mixed>
     */
    public function projectSafeConfiguration(?array $config, bool $includeItemOptions = false): array
    {
        if ($config === null || $config === []) {
            return [];
        }

        $safe = [];

        $surfaceTheme = $config['surface_theme'] ?? null;
        if (is_string($surfaceTheme) && in_array($surfaceTheme, ['dark', 'light', 'graphite', 'champagne', 'media'], true)) {
            $safe['surface_theme'] = $surfaceTheme;
        }

        if (is_string($config['highlighted_phrase'] ?? null) && trim($config['highlighted_phrase']) !== '') {
            $safe['highlighted_phrase'] = Str::limit(trim($config['highlighted_phrase']), 120, '');
        }

        if (array_key_exists('autoplay', $config)) {
            $safe['autoplay'] = (bool) $config['autoplay'];
        }

        if (isset($config['interval_ms']) && is_numeric($config['interval_ms'])) {
            $safe['interval_ms'] = max(4000, min(20000, (int) $config['interval_ms']));
        }

        if (isset($config['max_items']) && is_numeric($config['max_items'])) {
            $safe['max_items'] = max(1, min(12, (int) $config['max_items']));
        }

        $layoutStyle = $config['layout_style'] ?? null;
        if (is_string($layoutStyle) && in_array($layoutStyle, ['editorial-split', 'numbered-grid', 'feature-cards', 'checklist', 'timeline', 'alternating', 'split-columns'], true)) {
            $safe['layout_style'] = $layoutStyle;
        }

        if (is_string($config['cta_context'] ?? null) && trim($config['cta_context']) !== '') {
            $safe['cta_context'] = Str::limit(trim($config['cta_context']), 80, '');
        }

        $heroVariant = $config['hero_variant'] ?? null;
        if (is_string($heroVariant) && in_array($heroVariant, ['cinematic', 'editorial', 'split', 'video', 'compact'], true)) {
            $safe['hero_variant'] = $heroVariant;
        }

        $galleryLayout = $config['gallery_layout'] ?? null;
        if (is_string($galleryLayout) && in_array($galleryLayout, ['single', 'two-col', 'three-col', 'editorial-mixed'], true)) {
            $safe['gallery_layout'] = $galleryLayout;
        }

        $imageFit = $config['image_fit'] ?? null;
        if (is_string($imageFit) && in_array($imageFit, ['cover', 'contain'], true)) {
            $safe['image_fit'] = $imageFit;
        }

        $videoProvider = $config['video_provider'] ?? null;
        if (is_string($videoProvider) && in_array($videoProvider, ['youtube', 'vimeo', 'managed'], true)) {
            $safe['video_provider'] = $videoProvider;
        }

        $videoUrl = $config['video_url'] ?? null;
        if (is_string($videoUrl) && self::isApprovedVideoUrl(trim($videoUrl))) {
            $safe['video_url'] = trim($videoUrl);
        }

        if (array_key_exists('show_filters', $config)) {
            $safe['show_filters'] = (bool) $config['show_filters'];
        }

        if (array_key_exists('show_search', $config)) {
            $safe['show_search'] = (bool) $config['show_search'];
        }

        if (isset($config['per_page']) && is_numeric($config['per_page'])) {
            $safe['per_page'] = max(6, min(24, (int) $config['per_page']));
        }

        $stageKey = $config['stage_key'] ?? null;
        if (is_string($stageKey) && in_array($stageKey, ['pre_release', 'theatrical_release', 'post_release'], true)) {
            $safe['stage_key'] = $stageKey;
        }

        if (is_string($config['stage_number'] ?? null) && preg_match('/^[0-9]{2}$/', trim($config['stage_number'])) === 1) {
            $safe['stage_number'] = trim($config['stage_number']);
        }

        $secondary = $this->resolveCta(
            is_string($config['secondary_cta_label'] ?? null) ? $config['secondary_cta_label'] : null,
            is_string($config['secondary_cta_url'] ?? null) ? $config['secondary_cta_url'] : null,
        );
        if ($secondary !== null) {
            $safe['secondary_cta'] = $secondary;
        }

        if ($includeItemOptions) {
            if (is_array($config['related_service_slugs'] ?? null)) {
                $slugs = array_values(array_filter(
                    $config['related_service_slugs'],
                    static fn (mixed $v): bool => is_string($v) && trim($v) !== '',
                ));
                if ($slugs !== []) {
                    $safe['related_service_slugs'] = array_map(static fn (string $s): string => trim($s), $slugs);
                }
            }

            if (isset($config['focal_x']) && is_numeric($config['focal_x'])) {
                $safe['focal_x'] = max(0.0, min(1.0, (float) $config['focal_x']));
            }

            if (isset($config['focal_y']) && is_numeric($config['focal_y'])) {
                $safe['focal_y'] = max(0.0, min(1.0, (float) $config['focal_y']));
            }
        }

        return $safe;
    }

    /** @return array{label: string, href: string, target: string, rel: ?string}|null */
    public function resolveCta(?string $label, ?string $url): ?array
    {
        if ($label === null || trim($label) === '' || $url === null || ! $this->richText->isSafeHref($url)) {
            return null;
        }

        $isExternal = SafeDestination::external($url);

        return [
            'label' => trim($label),
            'href' => trim($url),
            'target' => $isExternal ? '_blank' : '_self',
            'rel' => $isExternal ? 'noopener noreferrer' : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>
     */
    private function projectPageFromSnapshot(Page $page, array $snapshot): array
    {
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];
        $seoSnap = is_array($snapshot['seo'] ?? null) ? $snapshot['seo'] : null;
        $snapshotSections = is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : [];
        $snapshotMedia = is_array($snapshot['media_assignments'] ?? null) ? $snapshot['media_assignments'] : [];
        $preloadedAssets = $this->preloadSnapshotAssets($snapshotSections, $snapshotMedia);

        return [
            'id' => $page->id,
            'title' => (string) ($attrs['title'] ?? $page->title),
            'slug' => $page->slug,
            'page_type' => $page->page_type->value,
            'template_key' => (string) ($attrs['template_key'] ?? $page->template_key),
            'excerpt' => $attrs['excerpt'] ?? $page->excerpt,
            'published_at' => $page->published_at?->utc()->toIso8601String(),
            'sections' => $this->projectSnapshotSections($snapshotSections, $preloadedAssets),
            'media' => $this->projectSnapshotMediaList($snapshotMedia, $preloadedAssets),
            'faqs' => $this->resolveAssignedFaqs(is_array($rels['faq_ids'] ?? null) ? $rels['faq_ids'] : []),
            'testimonials' => $this->resolveAssignedTestimonials(is_array($rels['testimonial_ids'] ?? null) ? $rels['testimonial_ids'] : []),
            'seo' => $this->projectSeoFromSnapshot($seoSnap, $page->seo, (string) ($attrs['title'] ?? $page->title), $attrs['excerpt'] ?? $page->excerpt, $this->canonicalForPage($page), $this->templateKeyForPage($page)),
        ];
    }

    /**
     * @param  array<mixed>  $sections
     * @param  Collection<int, MediaAsset>|null  $preloadedAssets
     * @return list<array<string, mixed>>
     */
    private function projectSnapshotSections(array $sections, ?Collection $preloadedAssets = null): array
    {
        $preloadedAssets ??= $this->preloadSnapshotAssets($sections, []);
        $out = [];
        foreach ($sections as $section) {
            if (! is_array($section) || ! ($section['is_enabled'] ?? true)) {
                continue;
            }

            $items = [];
            foreach (is_array($section['items'] ?? null) ? $section['items'] : [] as $item) {
                if (! is_array($item) || ! ($item['is_enabled'] ?? true)) {
                    continue;
                }
                $itemConfig = $this->projectSafeConfiguration(is_array($item['configuration'] ?? null) ? $item['configuration'] : null, true);
                $items[] = [
                    'item_type' => (string) ($item['item_type'] ?? 'text'),
                    'title' => $item['title'] ?? null,
                    'subtitle' => $item['subtitle'] ?? null,
                    'description' => $item['description'] ?? null,
                    'body_nodes' => $this->richText->toAst(is_string($item['body'] ?? null) ? $item['body'] : null),
                    'icon_key' => $item['icon_key'] ?? null,
                    'cta' => $this->resolveCta(is_string($item['link_label'] ?? null) ? $item['link_label'] : null, is_string($item['link_url'] ?? null) ? $item['link_url'] : null),
                    'config' => $itemConfig,
                    'media' => $this->projectSnapshotMediaList(is_array($item['media_assignments'] ?? null) ? $item['media_assignments'] : [], $preloadedAssets),
                ];
            }

            $blocks = [];
            if (is_array($section['reusable_block_ids'] ?? null) && $section['reusable_block_ids'] !== []) {
                $blocks = ReusableBlock::query()
                    ->published()
                    ->whereKey($section['reusable_block_ids'])
                    ->with('publishedRevision')
                    ->get()
                    ->map(function (ReusableBlock $block): array {
                        $bAttrs = is_array($block->publishedRevision?->snapshot['attributes'] ?? null)
                            ? $block->publishedRevision->snapshot['attributes']
                            : [];

                        return [
                            'block_key' => $block->block_key,
                            'block_type' => $block->block_type->value,
                            'heading' => $bAttrs['heading'] ?? $block->heading,
                            'body_nodes' => $this->richText->toAst((string) ($bAttrs['body'] ?? $block->body ?? '')),
                            'content' => $bAttrs['content'] ?? $block->content,
                        ];
                    })
                    ->values()
                    ->all();
            }

            $out[] = [
                'section_key' => (string) ($section['section_key'] ?? ''),
                'section_type' => (string) ($section['section_type'] ?? 'custom_structured'),
                'eyebrow' => $section['eyebrow'] ?? null,
                'heading' => $section['heading'] ?? null,
                'subheading' => $section['subheading'] ?? null,
                'description' => $section['description'] ?? null,
                'body_nodes' => $this->richText->toAst(is_string($section['body'] ?? null) ? $section['body'] : null),
                'layout_variant' => $section['layout_variant'] ?? null,
                'theme_variant' => (string) ($section['theme_variant'] ?? 'default'),
                'config' => $this->projectSafeConfiguration(is_array($section['configuration'] ?? null) ? $section['configuration'] : null),
                'items' => $items,
                'reusable_blocks' => $blocks,
                'media' => $this->projectSnapshotMediaList(is_array($section['media_assignments'] ?? null) ? $section['media_assignments'] : [], $preloadedAssets),
            ];
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function projectLiveSection(PageSection $section): array
    {
        return [
            'section_key' => $section->section_key,
            'section_type' => $section->section_type->value,
            'eyebrow' => $section->eyebrow,
            'heading' => $section->heading,
            'subheading' => $section->subheading,
            'description' => $section->description,
            'body_nodes' => $this->richText->toAst($section->body),
            'layout_variant' => $section->layout_variant,
            'theme_variant' => $section->theme_variant->value,
            'config' => $this->projectSafeConfiguration($section->configuration),
            'items' => $section->items->where('is_enabled', true)->values()->map(fn ($item): array => [
                'item_type' => $item->item_type->value,
                'title' => $item->title,
                'subtitle' => $item->subtitle,
                'description' => $item->description,
                'body_nodes' => $this->richText->toAst($item->body),
                'icon_key' => $item->icon_key,
                'cta' => $this->resolveCta($item->link_label, $item->link_url),
                'config' => $this->projectSafeConfiguration($item->configuration, true),
                'media' => $this->projectMediaAssignmentMap($item->mediaAssignments),
            ])->all(),
            'reusable_blocks' => $section->reusableBlocks->filter(fn (ReusableBlock $b): bool => $b->status === PublicationStatus::Published && $b->published_at !== null && ! $b->published_at->isFuture())
                ->values()
                ->map(fn (ReusableBlock $b): array => [
                    'block_key' => $b->block_key,
                    'block_type' => $b->block_type->value,
                    'heading' => $b->heading,
                    'body_nodes' => $this->richText->toAst($b->body),
                    'content' => $b->content,
                ])->all(),
            'media' => $this->projectMediaAssignmentMap($section->mediaAssignments),
        ];
    }

    /**
     * @param  array<mixed>  $sections
     * @param  array<mixed>  $rootAssignments
     * @return Collection<int, MediaAsset>
     */
    private function preloadSnapshotAssets(array $sections, array $rootAssignments): Collection
    {
        $ids = [];
        foreach ($rootAssignments as $row) {
            if (is_array($row) && is_numeric($row['media_asset_id'] ?? null)) {
                $ids[] = (int) $row['media_asset_id'];
            }
        }
        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }
            foreach (is_array($section['media_assignments'] ?? null) ? $section['media_assignments'] : [] as $row) {
                if (is_array($row) && is_numeric($row['media_asset_id'] ?? null)) {
                    $ids[] = (int) $row['media_asset_id'];
                }
            }
            foreach (is_array($section['items'] ?? null) ? $section['items'] : [] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                foreach (is_array($item['media_assignments'] ?? null) ? $item['media_assignments'] : [] as $row) {
                    if (is_array($row) && is_numeric($row['media_asset_id'] ?? null)) {
                        $ids[] = (int) $row['media_asset_id'];
                    }
                }
            }
        }

        $unique = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));

        return $unique !== []
            ? MediaAsset::query()->with('media')->whereKey($unique)->get()->keyBy('id')
            : collect();
    }

    /**
     * @param  array<mixed>  $assignments
     * @param  Collection<int, MediaAsset>|null  $preloadedAssets
     * @return array<string, list<array<string, mixed>>>
     */
    private function projectSnapshotMediaList(array $assignments, ?Collection $preloadedAssets = null): array
    {
        $ids = array_values(array_unique(array_filter(array_map(fn (mixed $a): int => is_array($a) ? (int) ($a['media_asset_id'] ?? 0) : 0, $assignments))));
        if ($preloadedAssets !== null) {
            $assets = $preloadedAssets;
        } else {
            $assets = $ids !== [] ? MediaAsset::query()->with('media')->whereKey($ids)->get()->keyBy('id') : collect();
        }

        $grouped = [];
        foreach ($assignments as $row) {
            $col = (string) ($row['collection_key'] ?? 'gallery');
            /** @var MediaAsset|null $asset */
            $asset = $assets->get((int) ($row['media_asset_id'] ?? 0));
            $descriptor = $this->resolveMediaDescriptor(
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
     * @param  iterable<int, MediaAssignment>  $assignments
     * @return array<string, list<array<string, mixed>>>
     */
    private function projectMediaAssignmentMap(iterable $assignments): array
    {
        $grouped = [];
        foreach ($assignments as $assignment) {
            $descriptor = $this->resolveMediaDescriptor(
                $assignment->mediaAsset,
                $assignment->alt_text_override,
                $assignment->caption_override,
            );
            if ($descriptor !== null) {
                $grouped[$assignment->collection_key->value][] = $descriptor;
            }
        }

        return $grouped;
    }

    /**
     * @param  iterable<int, Service|Industry|PortfolioProject>  $entities
     * @return Collection<int, MediaAsset>
     */
    private function preloadMediaFromEntities(iterable $entities): Collection
    {
        $ids = [];
        foreach ($entities as $entity) {
            $snapshot = $entity->publishedRevision?->snapshot;
            if (! is_array($snapshot) || ($snapshot['schema_version'] ?? 1) < 2) {
                continue;
            }
            foreach (is_array($snapshot['media_assignments'] ?? null) ? $snapshot['media_assignments'] : [] as $row) {
                if (is_array($row) && is_numeric($row['media_asset_id'] ?? null)) {
                    $ids[] = (int) $row['media_asset_id'];
                }
            }
        }

        $unique = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));

        return $unique !== []
            ? MediaAsset::query()->with('media')->whereKey($unique)->get()->keyBy('id')
            : collect();
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     * @param  iterable<int, MediaAssignment>  $live
     * @param  Collection<int, MediaAsset>|null  $preloadedAssets
     * @return array<string, list<array<string, mixed>>>
     */
    private function resolveSnapshotOrLiveMedia(?array $snapshot, iterable $live, ?Collection $preloadedAssets = null): array
    {
        if (is_array($snapshot) && ($snapshot['schema_version'] ?? 1) >= 2) {
            return $this->projectSnapshotMediaList(
                is_array($snapshot['media_assignments'] ?? null) ? $snapshot['media_assignments'] : [],
                $preloadedAssets,
            );
        }

        return $this->projectMediaAssignmentMap($live);
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     * @param  Collection<int, PageSection>  $liveSections
     * @return list<array<string, mixed>>
     */
    private function resolveSnapshotOrLiveSections(?array $snapshot, Collection $liveSections): array
    {
        if (is_array($snapshot) && ($snapshot['schema_version'] ?? 1) >= 2) {
            return $this->projectSnapshotSections(is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : []);
        }

        return array_values($liveSections->where('is_enabled', true)->map(fn ($s): array => $this->projectLiveSection($s))->all());
    }

    /**
     * @param  Collection<int, MediaAsset>|null  $preloadedAssets
     * @return array<string, mixed>
     */
    private function projectServiceSummary(Service $service, ?Collection $preloadedAssets = null): array
    {
        $snapshot = $service->publishedRevision?->snapshot;
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $href = $service->destination_type === ServiceDestination::DedicatedPage
            ? ($service->destination_url ?? '/film-promotions')
            : '/services/'.$service->slug;

        $media = $this->resolveSnapshotOrLiveMedia($snapshot, $service->mediaAssignments, $preloadedAssets);

        return [
            'id' => $service->id,
            'name' => (string) ($attrs['name'] ?? $service->name),
            'slug' => $service->slug,
            'short_description' => $attrs['short_description'] ?? $service->short_description,
            'icon_key' => $attrs['icon_key'] ?? $service->icon_key,
            'destination_type' => $service->destination_type->value,
            'href' => $href,
            'is_featured' => (bool) ($attrs['is_featured'] ?? $service->is_featured),
            'card_media' => $media['card'][0] ?? null,
        ];
    }

    /**
     * @param  Collection<int, MediaAsset>|null  $preloadedAssets
     * @return array<string, mixed>
     */
    private function projectIndustrySummary(Industry $industry, ?Collection $preloadedAssets = null): array
    {
        $snapshot = $industry->publishedRevision?->snapshot;
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $media = $this->resolveSnapshotOrLiveMedia($snapshot, $industry->mediaAssignments, $preloadedAssets);

        return [
            'id' => $industry->id,
            'name' => (string) ($attrs['name'] ?? $industry->name),
            'slug' => $industry->slug,
            'short_description' => $attrs['short_description'] ?? $industry->short_description,
            'icon_key' => $attrs['icon_key'] ?? $industry->icon_key,
            'href' => '/industries/'.$industry->slug,
            'is_featured' => (bool) ($attrs['is_featured'] ?? $industry->is_featured),
            'card_media' => $media['card'][0] ?? null,
        ];
    }

    /** @return array<string, mixed> */
    public function resolvePortfolioProjectSummary(PortfolioProject $project): array
    {
        return $this->projectPortfolioSummary($project);
    }

    /** @return array<string, mixed> */
    private function projectPortfolioSummary(PortfolioProject $project): array
    {
        $snapshot = $project->publishedRevision?->snapshot;
        $hasV2Snapshot = is_array($snapshot) && ($snapshot['schema_version'] ?? 1) >= 2;
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = $hasV2Snapshot && is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];
        $media = $this->resolveSnapshotOrLiveMedia($snapshot, $project->mediaAssignments);

        $clientName = null;
        if ($project->relationLoaded('client') && $project->client !== null
            && $project->client->status->value === 'active'
            && $project->client->is_public
            && $project->client->logo_publication_approved_at !== null
            && ! $project->client->logo_publication_approved_at->isFuture()) {
            $clientName = $project->client->name;
        } elseif (! empty($attrs['display_client_name'] ?? $project->display_client_name)) {
            $clientName = (string) ($attrs['display_client_name'] ?? $project->display_client_name);
        }

        $categories = $this->resolveProjectCategories($project, $hasV2Snapshot, $rels);
        $services = $this->resolveProjectServices($project, $hasV2Snapshot, $rels);
        $serviceNames = array_map(static fn (array $s): string => (string) $s['name'], $services);

        $hasCaseStudy = $project->relationLoaded('caseStudy')
            && $project->caseStudy instanceof CaseStudy
            && $project->caseStudy->status === PublicationStatus::Published
            && $project->caseStudy->published_at !== null
            && ! $project->caseStudy->published_at->isFuture();

        return [
            'id' => $project->id,
            'title' => (string) ($attrs['title'] ?? $project->title),
            'slug' => $project->slug,
            'project_type' => (string) ($attrs['project_type'] ?? $project->project_type),
            'short_description' => $attrs['short_description'] ?? $project->short_description,
            'client_name' => $clientName,
            'year' => $project->completed_at?->format('Y') ?? $project->project_date?->format('Y'),
            'href' => '/portfolio/'.$project->slug,
            'is_featured' => (bool) ($attrs['is_featured'] ?? $project->is_featured),
            'has_case_study' => $hasCaseStudy,
            'categories' => $categories,
            'services' => $serviceNames,
            'card_media' => $media['card'][0] ?? $media['featured'][0] ?? $media['hero'][0] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $rels
     * @return list<array{name: string, slug: string}>
     */
    private function resolveProjectCategories(PortfolioProject $project, bool $hasV2Snapshot, array $rels): array
    {
        if ($hasV2Snapshot && array_key_exists('category_ids', $rels)) {
            $ids = array_values(array_unique(array_map('intval', is_array($rels['category_ids']) ? $rels['category_ids'] : [])));
            if ($ids === []) {
                return [];
            }

            $active = PortfolioCategory::query()->where('is_active', true)->whereKey($ids)->get()->keyBy('id');

            $out = [];
            foreach ($ids as $id) {
                $cat = $active->get($id);
                if ($cat instanceof PortfolioCategory) {
                    $out[] = ['name' => $cat->name, 'slug' => $cat->slug];
                }
            }

            return $out;
        }

        $out = [];
        foreach ($project->categories as $c) {
            if ($c->is_active) {
                $out[] = ['name' => $c->name, 'slug' => $c->slug];
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $rels
     * @return list<array<string, mixed>>
     */
    private function resolveProjectServices(PortfolioProject $project, bool $hasV2Snapshot, array $rels): array
    {
        if ($hasV2Snapshot && array_key_exists('service_ids', $rels)) {
            $ids = array_values(array_unique(array_map('intval', is_array($rels['service_ids']) ? $rels['service_ids'] : [])));
            if ($ids === []) {
                return [];
            }

            $published = Service::query()->published()->whereKey($ids)->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])->get()->keyBy('id');

            $out = [];
            foreach ($ids as $id) {
                $item = $published->get($id);
                if ($item instanceof Service) {
                    $out[] = $this->projectServiceSummary($item);
                }
            }

            return $out;
        }

        $out = [];
        foreach ($project->services as $s) {
            if ($s->status === PublicationStatus::Published && $s->published_at !== null && ! $s->published_at->isFuture()) {
                $out[] = $this->projectServiceSummary($s);
            }
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $rels
     * @return list<array<string, mixed>>
     */
    private function resolveProjectIndustries(PortfolioProject $project, bool $hasV2Snapshot, array $rels): array
    {
        if ($hasV2Snapshot && array_key_exists('industry_ids', $rels)) {
            $ids = array_values(array_unique(array_map('intval', is_array($rels['industry_ids']) ? $rels['industry_ids'] : [])));
            if ($ids === []) {
                return [];
            }

            $published = Industry::query()->published()->whereKey($ids)->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])->get()->keyBy('id');

            $out = [];
            foreach ($ids as $id) {
                $item = $published->get($id);
                if ($item instanceof Industry) {
                    $out[] = $this->projectIndustrySummary($item);
                }
            }

            return $out;
        }

        $out = [];
        foreach ($project->industries as $i) {
            if ($i->status === PublicationStatus::Published && $i->published_at !== null && ! $i->published_at->isFuture()) {
                $out[] = $this->projectIndustrySummary($i);
            }
        }

        return $out;
    }

    public static function isApprovedVideoUrl(?string $url): bool
    {
        if (! SafeDestination::external($url)) {
            return false;
        }

        $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));

        return in_array($host, [
            'youtube.com',
            'www.youtube.com',
            'youtu.be',
            'youtube-nocookie.com',
            'www.youtube-nocookie.com',
            'vimeo.com',
            'www.vimeo.com',
            'player.vimeo.com',
        ], true);
    }

    /** @param array<mixed> $faqIds
     * @return list<array<string, mixed>>
     */
    private function resolveAssignedFaqs(array $faqIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $faqIds)));
        if ($ids === []) {
            return [];
        }

        return array_values(Faq::query()
            ->published()
            ->whereKey($ids)
            ->with('publishedRevision')
            ->ordered()
            ->get()
            ->map(function (Faq $faq): array {
                $attrs = is_array($faq->publishedRevision?->snapshot['attributes'] ?? null)
                    ? $faq->publishedRevision->snapshot['attributes']
                    : [];

                return [
                    'id' => $faq->id,
                    'question' => (string) ($attrs['question'] ?? $faq->question),
                    'answer_nodes' => $this->richText->toAst((string) ($attrs['answer'] ?? $faq->answer)),
                ];
            })
            ->all());
    }

    /** @param array<mixed> $testimonialIds
     * @return list<array<string, mixed>>
     */
    private function resolveAssignedTestimonials(array $testimonialIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $testimonialIds)));
        if ($ids === []) {
            return [];
        }

        return array_values(Testimonial::query()
            ->publiclyVisible()
            ->whereKey($ids)
            ->with(['publishedRevision', 'mediaAssignments.mediaAsset.media'])
            ->ordered()
            ->get()
            ->map(fn (Testimonial $t): array => $this->projectTestimonial($t))
            ->all());
    }

    /** @return array<string, mixed> */
    private function projectTestimonial(Testimonial $testimonial): array
    {
        $attrs = is_array($testimonial->publishedRevision?->snapshot['attributes'] ?? null)
            ? $testimonial->publishedRevision->snapshot['attributes']
            : [];

        return [
            'id' => $testimonial->id,
            'author_name' => (string) ($attrs['author_name'] ?? $testimonial->author_name),
            'author_designation' => $attrs['author_designation'] ?? $testimonial->author_designation,
            'organization_name' => $attrs['organization_name'] ?? $testimonial->organization_name,
            'testimonial' => (string) ($attrs['testimonial'] ?? $testimonial->testimonial),
            'rating' => $testimonial->rating,
            'avatar' => $this->projectMediaAssignmentMap($testimonial->mediaAssignments)['avatar'][0] ?? null,
        ];
    }

    /** @return array<string, mixed> */
    private function projectSeo(?SeoMetadata $seo, string $fallbackTitle, ?string $fallbackDescription, string $path, string $templateKey = 'page'): array
    {
        return $this->seoResolver->resolve(
            seoSnap: null,
            liveSeo: $seo,
            contentTitle: $fallbackTitle,
            contentDescription: $fallbackDescription,
            path: $path,
            templateKey: $templateKey,
        );
    }

    /**
     * @param  array<string, mixed>|null  $seoSnap
     * @return array<string, mixed>
     */
    private function projectSeoFromSnapshot(?array $seoSnap, ?SeoMetadata $liveSeo, string $fallbackTitle, ?string $fallbackDescription, string $path, string $templateKey = 'page'): array
    {
        return $this->seoResolver->resolve(
            seoSnap: $seoSnap,
            liveSeo: $liveSeo,
            contentTitle: $fallbackTitle,
            contentDescription: $fallbackDescription,
            path: $path,
            templateKey: $templateKey,
        );
    }

    private function canonicalForPage(Page $page): string
    {
        return match ($page->page_type->value) {
            'home' => '/',
            'custom' => '/pages/'.$page->slug,
            default => '/'.$page->slug,
        };
    }

    private function templateKeyForPage(Page $page): string
    {
        return match ($page->page_type->value) {
            'film-promotions' => 'film_promotions',
            'legal' => 'legal',
            default => 'page',
        };
    }
}
