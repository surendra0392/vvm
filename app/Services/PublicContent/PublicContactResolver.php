<?php

namespace App\Services\PublicContent;

use App\Enums\EnquiryType;
use App\Enums\SectionType;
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
use App\Models\Setting;
use App\Services\Crm\EnquirySubmissionTokenService;
use App\Services\Editorial\ContentGraphService;
use App\Services\Media\MediaService;
use App\Services\RichText\RichTextSanitizer;
use App\Support\Crm\EnquiryFormSchema;
use App\Support\SafeDestination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

/**
 * Authoritative Phase 09O Contact & Enquiry page assembler for both public rendering (`GET /contact`)
 * and authorized administrator previews (`/admin/pages/{page}/preview`).
 */
final class PublicContactResolver
{
    public const string CANONICAL_PATH = '/contact';

    public function __construct(
        private readonly PublicContentResolver $contentResolver,
        private readonly EnquirySubmissionTokenService $tokens,
        private readonly ContentGraphService $graph,
        private readonly MediaService $media,
        private readonly RichTextSanitizer $richText,
    ) {}

    /** @return array<string, mixed> */
    public function resolvePublic(Request $request): array
    {
        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Contact', 'href' => self::CANONICAL_PATH, 'available' => true],
        ];
        $defaultSeo = $this->defaultSeo(
            'Contact Us | '.config()->string('app.name'),
            'Get in touch with Visual Vibe Media to discuss digital marketing, creative branding, media production, influencer marketing and film promotion requirements.',
        );
        $securityTokens = $this->tokens->issue($request);
        $services = $this->safeResolveServices();
        $industries = $this->safeResolveIndustries();
        $context = $this->resolveValidatedContext($request, $services, $industries);
        $privacy = $this->resolvePrivacyNotice();
        $formSchema = EnquiryFormSchema::forPublicFrontend();

        try {
            if (! Schema::hasTable('pages')) {
                return $this->emptyPayload($breadcrumbs, $defaultSeo, $services, $industries, $context, $privacy, $formSchema, $securityTokens);
            }

            $page = $this->contentResolver->resolvePage('contact');
            $faqs = $this->resolvePublishedContactFaqs($page);

            if ($page === null) {
                $fallback = $this->emptyPayload($breadcrumbs, $defaultSeo, $services, $industries, $context, $privacy, $formSchema, $securityTokens);
                $fallback['faqs'] = $faqs;
                $fallback['json_ld'] = $this->buildJsonLd($breadcrumbs, $defaultSeo, $faqs);

                return $fallback;
            }

            $rawSections = is_array($page['sections'] ?? null) ? array_values($page['sections']) : [];
            $sections = $this->finalizeSections(array_values(array_filter($rawSections, 'is_array')));
            $resolvedSeo = $this->buildPublicSeo(is_array($page['seo'] ?? null) ? $page['seo'] : null, $defaultSeo);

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
                'sections' => $sections,
                'services' => $services,
                'industries' => $industries,
                'context' => $context,
                'form_schema' => $formSchema,
                'privacy' => $privacy,
                'security' => $securityTokens,
                'faqs' => $faqs,
                'seo' => $resolvedSeo,
                'json_ld' => $this->buildJsonLd($breadcrumbs, $resolvedSeo, $faqs),
            ];
        } catch (Throwable) {
            return $this->emptyPayload($breadcrumbs, $defaultSeo, $services, $industries, $context, $privacy, $formSchema, $securityTokens);
        }
    }

    /** @return array<string, mixed> */
    public function resolveAdminPreview(Page $page, Admin $admin, ?ContentRevision $revision = null): array
    {
        $snapshot = $revision !== null && ($revision->snapshot['schema_version'] ?? 1) >= 2
            ? $revision->snapshot
            : $this->graph->captureSnapshot($page);

        $sections = $this->finalizeSections($this->projectAdminSections($snapshot, $admin));
        $attrs = is_array($snapshot['attributes'] ?? null) ? $snapshot['attributes'] : [];
        $rels = is_array($snapshot['relationships'] ?? null) ? $snapshot['relationships'] : [];

        $publishedServices = $this->safeResolveServices();
        $services = $publishedServices !== [] ? $publishedServices : $this->previewCatalogServices();
        $publishedIndustries = $this->safeResolveIndustries();
        $industries = $publishedIndustries !== [] ? $publishedIndustries : $this->previewCatalogIndustries();

        $faqIds = is_array($rels['faq_ids'] ?? null)
            ? array_values(array_unique(array_map('intval', $rels['faq_ids'])))
            : array_values($page->faqAssignments()->pluck('faq_id')->map(fn (mixed $v): int => (int) $v)->all());

        $faqs = $faqIds !== []
            ? Faq::query()->whereKey($faqIds)->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (Faq $f): array => [
                    'id' => $f->id,
                    'question' => $f->question,
                    'answer_nodes' => $this->richText->toAst((string) $f->answer),
                    'category' => $f->faqCategory?->name,
                ])
                ->values()
                ->all()
            : [];

        $breadcrumbs = [
            ['label' => 'Home', 'href' => '/', 'available' => true],
            ['label' => 'Contact', 'href' => self::CANONICAL_PATH, 'available' => true],
        ];
        $seo = $this->defaultSeo(
            'Preview: Contact Us | '.config()->string('app.name'),
            (string) ($attrs['excerpt'] ?? $page->excerpt ?? ''),
        );

        return [
            'is_published' => true,
            'is_preview' => true,
            'has_hero' => $this->hasHeroSection($sections),
            'page' => [
                'id' => $page->id,
                'title' => (string) ($attrs['title'] ?? $page->title),
                'slug' => $page->slug,
                'published_at' => $page->published_at?->toIso8601String(),
            ],
            'breadcrumbs' => $breadcrumbs,
            'sections' => $sections,
            'services' => $services,
            'industries' => $industries,
            'context' => [
                'initial_type' => EnquiryType::Service->value,
                'initial_service_ids' => [],
                'initial_industry_id' => null,
                'project' => null,
                'film_campaign' => null,
                'context_notice' => null,
                'source_page' => self::CANONICAL_PATH,
                'source_channel' => 'admin_preview',
                'utm' => [],
            ],
            'form_schema' => EnquiryFormSchema::forPublicFrontend(),
            'privacy' => $this->resolvePrivacyNotice(),
            'security' => [
                'submission_token' => '',
                'idempotency_key' => '',
            ],
            'faqs' => $faqs,
            'seo' => $seo,
            'json_ld' => [],
        ];
    }

    /**
     * Validate contextual URL parameters strictly against published records.
     * Unknown, unpublished, draft, or confidential references silently fall back without leaking existence.
     *
     * @param  list<array<string, mixed>>  $services
     * @param  list<array<string, mixed>>  $industries
     * @return array<string, mixed>
     */
    private function resolveValidatedContext(Request $request, array $services, array $industries): array
    {
        $servicesBySlug = [];
        foreach ($services as $s) {
            $servicesBySlug[$s['slug']] = $s;
        }
        $industriesBySlug = [];
        foreach ($industries as $i) {
            $industriesBySlug[$i['slug']] = $i;
        }

        $requestedType = EnquiryFormSchema::normalizeType(is_string($request->query('type')) ? $request->query('type') : null);
        $rawServiceSlug = is_string($request->query('service')) ? strtolower(trim($request->query('service'))) : null;
        $rawIndustrySlug = is_string($request->query('industry')) ? strtolower(trim($request->query('industry'))) : null;
        $rawProjectSlug = is_string($request->query('project')) ? strtolower(trim($request->query('project'))) : null;
        $rawCampaignSlug = is_string($request->query('campaign')) ? strtolower(trim($request->query('campaign'))) : null;

        $matchedService = ($rawServiceSlug !== null && isset($servicesBySlug[$rawServiceSlug]))
            ? $servicesBySlug[$rawServiceSlug]
            : null;
        $matchedIndustry = ($rawIndustrySlug !== null && isset($industriesBySlug[$rawIndustrySlug]))
            ? $industriesBySlug[$rawIndustrySlug]
            : null;

        $matchedProject = null;
        $suggestedServiceIds = [];
        $suggestedIndustryId = null;

        if ($rawProjectSlug !== null && preg_match('/^[a-z0-9-]+$/', $rawProjectSlug) === 1) {
            $project = PortfolioProject::query()
                ->published()
                ->where('slug', $rawProjectSlug)
                ->with([
                    'services' => fn ($q) => $q->published()->orderBy('sort_order'),
                    'industries' => fn ($q) => $q->published()->orderBy('sort_order'),
                ])
                ->first();

            if ($project !== null) {
                $matchedProject = [
                    'slug' => $project->slug,
                    'title' => $project->title,
                    'project_type' => $project->project_type,
                    'href' => '/portfolio/'.$project->slug,
                ];
                foreach ($project->services as $ps) {
                    if (isset($servicesBySlug[$ps->slug])) {
                        $suggestedServiceIds[] = (int) $servicesBySlug[$ps->slug]['id'];
                    }
                }
                $firstInd = $project->industries->first();
                if ($firstInd !== null && isset($industriesBySlug[$firstInd->slug])) {
                    $suggestedIndustryId = (int) $industriesBySlug[$firstInd->slug]['id'];
                }
            }
        }

        $matchedCampaign = null;
        if ($rawCampaignSlug !== null && preg_match('/^[a-z0-9-]+$/', $rawCampaignSlug) === 1) {
            $campaign = FilmCampaign::query()
                ->published()
                ->where('slug', $rawCampaignSlug)
                ->first();

            if ($campaign !== null) {
                $matchedCampaign = [
                    'slug' => $campaign->slug,
                    'title' => $campaign->film_title ?: $campaign->title,
                ];
            }
        }

        // Determine initial visitor-facing enquiry type from validated context.
        $initialType = $requestedType;
        if ($initialType === null) {
            if ($matchedCampaign !== null || ($matchedService !== null && $matchedService['slug'] === 'film-entertainment-promotions')) {
                $initialType = EnquiryType::FilmPromotion;
            } elseif ($matchedProject !== null || $matchedService !== null || $matchedIndustry !== null) {
                $initialType = EnquiryType::Service;
            } else {
                $initialType = EnquiryType::General;
            }
        } elseif ($matchedService !== null && $matchedService['slug'] === 'film-entertainment-promotions' && $requestedType === EnquiryType::Service) {
            $initialType = EnquiryType::FilmPromotion;
        }

        // Build suggested services & industry cleanly.
        $initialServiceIds = [];
        if ($matchedService !== null) {
            $initialServiceIds[] = (int) $matchedService['id'];
        }
        foreach ($suggestedServiceIds as $sid) {
            if (! in_array($sid, $initialServiceIds, true)) {
                $initialServiceIds[] = $sid;
            }
        }
        if ($initialType === EnquiryType::FilmPromotion && $initialServiceIds === [] && isset($servicesBySlug['film-entertainment-promotions'])) {
            $initialServiceIds[] = (int) $servicesBySlug['film-entertainment-promotions']['id'];
        }

        $initialIndustryId = $matchedIndustry !== null ? (int) $matchedIndustry['id'] : $suggestedIndustryId;
        if ($initialType === EnquiryType::FilmPromotion && $initialIndustryId === null && isset($industriesBySlug['film-entertainment'])) {
            $initialIndustryId = (int) $industriesBySlug['film-entertainment']['id'];
        }

        // Build contextual notice without exposing private data.
        $contextNotice = null;
        if ($initialType === EnquiryType::FilmPromotion) {
            $contextNotice = $matchedCampaign !== null
                ? "Let's discuss promotional strategy for your film campaign — inspired by {$matchedCampaign['title']}."
                : "Let's discuss your film promotional requirements across pre-release, theatrical release and post-release stages.";
        } elseif ($matchedProject !== null) {
            $contextNotice = "Tell us about a project similar to {$matchedProject['title']}. You may adjust services, industry or scope below.";
        } elseif ($matchedService !== null && $matchedIndustry !== null) {
            $contextNotice = "You're enquiring about {$matchedService['name']} for {$matchedIndustry['name']}.";
        } elseif ($matchedService !== null) {
            $contextNotice = "You're enquiring about {$matchedService['name']}.";
        } elseif ($matchedIndustry !== null) {
            $contextNotice = "You're exploring creative solutions for {$matchedIndustry['name']}.";
        }

        $sourcePage = self::CANONICAL_PATH;
        $rawSource = $request->query('source_page');
        if (is_string($rawSource) && SafeDestination::internal($rawSource)) {
            $sourcePage = $rawSource;
        } elseif ($request->headers->has('referer')) {
            $refererHost = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
            $refererPath = parse_url((string) $request->headers->get('referer'), PHP_URL_PATH);
            $appHost = parse_url(config()->string('app.url'), PHP_URL_HOST);
            if ($refererHost === $appHost && is_string($refererPath) && SafeDestination::internal($refererPath)) {
                $sourcePage = $refererPath;
            }
        }

        $utm = [];
        foreach (['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $utmKey) {
            $rawVal = $request->query($utmKey);
            if (is_string($rawVal) && trim($rawVal) !== '') {
                $clean = Str::limit(trim(str_replace(["\0", "\r", "\n"], '', $rawVal)), 255, '');
                if ($clean !== '') {
                    $utm[$utmKey] = $clean;
                }
            }
        }

        return [
            'initial_type' => $initialType->value,
            'initial_service_ids' => $initialServiceIds,
            'initial_industry_id' => $initialIndustryId,
            'context_service_slug' => $matchedService['slug'] ?? null,
            'context_industry_slug' => $matchedIndustry['slug'] ?? null,
            'project' => $matchedProject,
            'film_campaign' => $matchedCampaign,
            'context_notice' => $contextNotice,
            'source_page' => $sourcePage,
            'source_channel' => $utm !== [] ? 'campaign_utm' : 'website',
            'utm' => $utm,
        ];
    }

    /** @return array<string, mixed> */
    private function resolvePrivacyNotice(): array
    {
        $policyPage = Route::has('public.privacy-policy') && Schema::hasTable('pages')
            ? Page::query()->published()->where('slug', 'privacy-policy')->with('publishedRevision')->first()
            : null;
        $policyPublished = $policyPage !== null;

        $consentVersion = '2026-12-draft-v1';
        if ($policyPage !== null) {
            $revNumber = $policyPage->publishedRevision !== null ? $policyPage->publishedRevision->version_number : 1;
            $consentVersion = "privacy-policy:v{$revNumber}";
        } else {
            try {
                if (Schema::hasTable('settings')) {
                    $configured = Setting::query()
                        ->where('group', 'enquiries')
                        ->where('key', 'consent_version')
                        ->value('value');
                    if (is_string($configured) && trim($configured) !== '') {
                        $consentVersion = trim($configured);
                    }
                }
            } catch (Throwable) {
                // Fall back cleanly when settings table is unavailable.
            }
        }

        return [
            'available' => $policyPublished,
            'href' => $policyPublished ? '/privacy-policy' : null,
            'is_draft_notice' => ! $policyPublished,
            'consent_version' => $consentVersion,
            'policy_revision_id' => $policyPage?->published_revision_id,
            'policy_published_at' => $policyPage?->published_at?->toIso8601String(),
            'statement' => 'I have read the Privacy Policy and understand that Visual Vibe Media will use the information I provide to respond to my enquiry.',
        ];
    }

    /** @return list<array<string, mixed>> */
    private function safeResolveServices(): array
    {
        try {
            if (! Schema::hasTable('services')) {
                return [];
            }

            return array_map(static fn (array $s): array => [
                'id' => (int) $s['id'],
                'name' => (string) $s['name'],
                'slug' => (string) $s['slug'],
                'short_description' => $s['short_description'] ?? null,
                'destination_type' => (string) ($s['destination_type'] ?? 'detail'),
            ], $this->contentResolver->resolveServices());
        } catch (Throwable) {
            return [];
        }
    }

    /** @return list<array<string, mixed>> */
    private function safeResolveIndustries(): array
    {
        try {
            if (! Schema::hasTable('industries')) {
                return [];
            }

            return array_map(static fn (array $i): array => [
                'id' => (int) $i['id'],
                'name' => (string) $i['name'],
                'slug' => (string) $i['slug'],
                'short_description' => $i['short_description'] ?? null,
            ], $this->contentResolver->resolveIndustries());
        } catch (Throwable) {
            return [];
        }
    }

    /** @return list<array<string, mixed>> */
    private function previewCatalogServices(): array
    {
        return array_values(Service::query()
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'short_description', 'destination_type'])
            ->map(static fn (Service $s): array => [
                'id' => $s->id,
                'name' => $s->name,
                'slug' => $s->slug,
                'short_description' => $s->short_description,
                'destination_type' => $s->destination_type->value,
            ])
            ->all());
    }

    /** @return list<array<string, mixed>> */
    private function previewCatalogIndustries(): array
    {
        return array_values(Industry::query()
            ->orderBy('sort_order')
            ->get(['id', 'name', 'slug', 'short_description'])
            ->map(static fn (Industry $i): array => [
                'id' => $i->id,
                'name' => $i->name,
                'slug' => $i->slug,
                'short_description' => $i->short_description,
            ])
            ->all());
    }

    /**
     * @param  array<string, mixed>|null  $page
     * @return list<array<string, mixed>>
     */
    private function resolvePublishedContactFaqs(?array $page): array
    {
        $seen = [];
        $out = [];

        if (is_array($page['faqs'] ?? null)) {
            foreach ($page['faqs'] as $faq) {
                $key = (int) ($faq['id'] ?? 0);
                if ($key > 0) {
                    $seen[$key] = true;
                }
                $out[] = $faq;
            }
        }

        if (Schema::hasTable('faqs')) {
            $categoryFaqs = Faq::query()
                ->published()
                ->whereHas('faqCategory', fn (Builder $q) => $q->where('slug', 'project-enquiries'))
                ->ordered()
                ->get();

            foreach ($categoryFaqs as $faq) {
                if (isset($seen[$faq->id])) {
                    continue;
                }
                $seen[$faq->id] = true;
                $out[] = [
                    'id' => $faq->id,
                    'question' => $faq->question,
                    'answer_nodes' => $this->richText->toAst((string) $faq->answer),
                    'category' => 'Project Enquiries',
                ];
            }
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     * @return list<array<string, mixed>>
     */
    private function finalizeSections(array $sections): array
    {
        return $sections;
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
     * @param  array<mixed>  $rawAssignments
     * @return array<string, list<array<string, mixed>>>
     */
    private function projectAdminPreviewMediaList(array $rawAssignments, Admin $admin): array
    {
        $grouped = [];
        foreach ($rawAssignments as $entry) {
            if (! is_array($entry) || empty($entry['media_asset_id'])) {
                continue;
            }
            $asset = MediaAsset::query()->with('media')->find((int) $entry['media_asset_id']);
            if ($asset === null || ! $this->media->canAdminAccessAsset($admin, $asset)) {
                continue;
            }
            $descriptor = $this->contentResolver->resolveAdminPreviewMediaDescriptor(
                $asset,
                is_string($entry['alt_text_override'] ?? null) ? $entry['alt_text_override'] : null,
                is_string($entry['caption_override'] ?? null) ? $entry['caption_override'] : null,
            );
            $col = (string) ($entry['collection_key'] ?? 'default');
            $grouped[$col][] = $descriptor;
        }

        return $grouped;
    }

    /**
     * @param  list<array{label: string, href: string, available: bool}>  $breadcrumbs
     * @param  array<string, mixed>  $seo
     * @param  list<array<string, mixed>>  $services
     * @param  list<array<string, mixed>>  $industries
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $privacy
     * @param  array<string, mixed>  $formSchema
     * @param  array{submission_token: string, idempotency_key: string}  $securityTokens
     * @return array<string, mixed>
     */
    private function emptyPayload(
        array $breadcrumbs,
        array $seo,
        array $services,
        array $industries,
        array $context,
        array $privacy,
        array $formSchema,
        array $securityTokens,
    ): array {
        return [
            'is_published' => false,
            'is_preview' => false,
            'has_hero' => false,
            'page' => null,
            'breadcrumbs' => $breadcrumbs,
            'sections' => [],
            'services' => $services,
            'industries' => $industries,
            'context' => $context,
            'form_schema' => $formSchema,
            'privacy' => $privacy,
            'security' => $securityTokens,
            'faqs' => [],
            'seo' => $seo,
            'json_ld' => $this->buildJsonLd($breadcrumbs, $seo, []),
        ];
    }

    /** @return array<string, mixed> */
    private function defaultSeo(string $title, string $description): array
    {
        $canonical = rtrim(config()->string('site.canonical_url'), '/').self::CANONICAL_PATH;

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'og_title' => $title,
            'og_description' => $description,
            'og_image' => null,
            'robots_index' => false,
            'robots_follow' => false,
        ];
    }

    /**
     * Canonical URL is always anchored to `/contact` so query-string context variants never create duplicate SEO URLs.
     *
     * @param  array<string, mixed>|null  $pageSeo
     * @param  array<string, mixed>  $fallback
     * @return array<string, mixed>
     */
    private function buildPublicSeo(?array $pageSeo, array $fallback): array
    {
        if ($pageSeo === null) {
            return $fallback;
        }

        return [
            'title' => $pageSeo['title'] ?? $fallback['title'],
            'description' => $pageSeo['description'] ?? $fallback['description'],
            'canonical' => $fallback['canonical'],
            'og_title' => $pageSeo['og_title'] ?? $pageSeo['title'] ?? $fallback['og_title'],
            'og_description' => $pageSeo['og_description'] ?? $pageSeo['description'] ?? $fallback['og_description'],
            'og_image' => $pageSeo['og_image'] ?? $fallback['og_image'],
            'robots_index' => (bool) ($pageSeo['robots_index'] ?? false),
            'robots_follow' => (bool) ($pageSeo['robots_follow'] ?? false),
        ];
    }

    /**
     * @param  list<array{label: string, href: string, available: bool}>  $breadcrumbs
     * @param  array<string, mixed>  $seo
     * @param  list<array<string, mixed>>  $faqs
     * @return list<array<string, mixed>>
     */
    private function buildJsonLd(array $breadcrumbs, array $seo, array $faqs): array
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

        $graph = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => $crumbItems,
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'ContactPage',
                'name' => (string) ($seo['title'] ?? 'Contact Us | Visual Vibe Media'),
                'description' => (string) ($seo['description'] ?? ''),
                'url' => (string) ($seo['canonical'] ?? $base.self::CANONICAL_PATH),
                'mainEntity' => [
                    '@type' => 'Organization',
                    '@id' => $base.'/#organization',
                    'name' => config()->string('app.name', 'Visual Vibe Media'),
                    'url' => $base.'/',
                    'email' => config()->string('site.email', 'info@visualvibemedia.in'),
                ],
            ],
        ];

        $faqEntities = [];
        foreach ($faqs as $faq) {
            $question = is_string($faq['question'] ?? null) ? trim($faq['question']) : '';
            $answer = $this->extractPlainAnswerText(is_array($faq['answer_nodes'] ?? null) ? $faq['answer_nodes'] : []);
            if ($question !== '' && $answer !== '') {
                $faqEntities[] = [
                    '@type' => 'Question',
                    'name' => $question,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $answer,
                    ],
                ];
            }
        }

        if ($faqEntities !== []) {
            $graph[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $faqEntities,
            ];
        }

        return $graph;
    }

    /** @param array<mixed> $nodes */
    private function extractPlainAnswerText(array $nodes): string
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
                $chunks[] = $this->extractPlainAnswerText($node['children']);
            }
        }

        return trim(preg_replace('/\s+/', ' ', implode(' ', $chunks)) ?? '');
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
