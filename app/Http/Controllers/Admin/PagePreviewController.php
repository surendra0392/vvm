<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageType;
use App\Models\Admin;
use App\Models\ContentRevision;
use App\Models\Page;
use App\Services\PublicContent\PublicCatalogResolver;
use App\Services\PublicContent\PublicContactResolver;
use App\Services\PublicContent\PublicFilmPromotionsResolver;
use App\Services\PublicContent\PublicHomepageResolver;
use App\Services\PublicContent\PublicLegalResolver;
use App\Services\PublicContent\PublicPortfolioResolver;
use App\Services\PublicContent\PublicSiteDataService;
use App\Services\RichText\RichTextSanitizer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class PagePreviewController
{
    public function __construct(
        private readonly RichTextSanitizer $richText,
        private readonly PublicHomepageResolver $homepageResolver,
        private readonly PublicCatalogResolver $catalogResolver,
        private readonly PublicPortfolioResolver $portfolioResolver,
        private readonly PublicFilmPromotionsResolver $filmPromotionsResolver,
        private readonly PublicContactResolver $contactResolver,
        private readonly PublicLegalResolver $legalResolver,
        private readonly PublicSiteDataService $publicSiteData,
    ) {}

    public function show(Request $request, Page $page): HttpResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $revisionId = $request->query('revision');
        $revision = null;

        if (is_numeric($revisionId)) {
            $revision = ContentRevision::query()
                ->where('revisionable_type', 'page')
                ->where('revisionable_id', $page->id)
                ->findOrFail((int) $revisionId);
        }

        $previewMode = $revision === null
            ? 'working_draft'
            : ($page->published_revision_id === $revision->id ? 'published_revision' : 'historical_revision');

        if ($page->page_type === PageType::Home) {
            return $this->previewResponse($request, [
                'page' => [
                    'id' => $page->id,
                    'title' => $page->title,
                    'slug' => $page->slug,
                    'page_type' => $page->page_type->value,
                    'excerpt' => $page->excerpt,
                    'status' => $page->status->value,
                    'sections' => [],
                ],
                'previewMode' => $previewMode,
                'revisionNumber' => $revision?->version_number,
                'homepagePreview' => $this->homepageResolver->resolveAdminPreview($page, $admin, $revision),
                'aboutPreview' => null,
                'servicesIndexPreview' => null,
                'industriesIndexPreview' => null,
                'portfolioIndexPreview' => null,
                'filmPromotionsPreview' => null,
                'contactPreview' => null,
                'publicSite' => $this->publicSiteData->resolve($request),
            ]);
        }

        if (in_array($page->page_type, [PageType::About, PageType::Services, PageType::Industries, PageType::Portfolio, PageType::FilmPromotions, PageType::Contact], true)) {
            return $this->previewResponse($request, [
                'page' => [
                    'id' => $page->id,
                    'title' => $page->title,
                    'slug' => $page->slug,
                    'page_type' => $page->page_type->value,
                    'excerpt' => $page->excerpt,
                    'status' => $page->status->value,
                    'sections' => [],
                ],
                'previewMode' => $previewMode,
                'revisionNumber' => $revision?->version_number,
                'homepagePreview' => null,
                'aboutPreview' => $page->page_type === PageType::About
                    ? $this->catalogResolver->resolveAboutAdminPreview($page, $admin, $revision)
                    : null,
                'servicesIndexPreview' => $page->page_type === PageType::Services
                    ? $this->catalogResolver->resolveServicesIndexAdminPreview($page, $admin, $revision)
                    : null,
                'industriesIndexPreview' => $page->page_type === PageType::Industries
                    ? $this->catalogResolver->resolveIndustriesIndexAdminPreview($page, $admin, $revision)
                    : null,
                'portfolioIndexPreview' => $page->page_type === PageType::Portfolio
                    ? $this->portfolioResolver->resolveIndexAdminPreview($page, $admin, $revision)
                    : null,
                'filmPromotionsPreview' => $page->page_type === PageType::FilmPromotions
                    ? $this->filmPromotionsResolver->resolveAdminPreview($page, $admin, $revision)
                    : null,
                'contactPreview' => $page->page_type === PageType::Contact
                    ? $this->contactResolver->resolveAdminPreview($page, $admin, $revision)
                    : null,
                'legalPreview' => null,
                'publicSite' => $this->publicSiteData->resolve($request),
            ]);
        }

        if (in_array($page->page_type, [PageType::Legal, PageType::Custom], true)) {
            return $this->previewResponse($request, [
                'page' => [
                    'id' => $page->id,
                    'title' => $page->title,
                    'slug' => $page->slug,
                    'page_type' => $page->page_type->value,
                    'excerpt' => $page->excerpt,
                    'status' => $page->status->value,
                    'sections' => [],
                ],
                'previewMode' => $previewMode,
                'revisionNumber' => $revision?->version_number,
                'homepagePreview' => null,
                'aboutPreview' => null,
                'servicesIndexPreview' => null,
                'industriesIndexPreview' => null,
                'portfolioIndexPreview' => null,
                'filmPromotionsPreview' => null,
                'contactPreview' => null,
                'legalPreview' => $this->legalResolver->resolveAdminPreview($page, $admin, $revision),
                'publicSite' => $this->publicSiteData->resolve($request),
            ]);
        }

        if ($revision !== null && ($revision->snapshot['schema_version'] ?? 1) >= 2) {
            $attrs = is_array($revision->snapshot['attributes'] ?? null) ? $revision->snapshot['attributes'] : [];
            $sections = [];
            foreach (is_array($revision->snapshot['sections'] ?? null) ? $revision->snapshot['sections'] : [] as $sec) {
                if (! is_array($sec) || ! ($sec['is_enabled'] ?? true)) {
                    continue;
                }
                $sections[] = [
                    'section_key' => (string) ($sec['section_key'] ?? ''),
                    'section_type' => (string) ($sec['section_type'] ?? 'custom_structured'),
                    'eyebrow' => $sec['eyebrow'] ?? null,
                    'heading' => $sec['heading'] ?? null,
                    'subheading' => $sec['subheading'] ?? null,
                    'description' => $sec['description'] ?? null,
                    'body_nodes' => $this->richText->toAst(is_string($sec['body'] ?? null) ? $sec['body'] : null),
                    'theme_variant' => (string) ($sec['theme_variant'] ?? 'default'),
                    'items' => array_values(array_map(fn (array $i): array => [
                        'item_type' => (string) ($i['item_type'] ?? 'text'),
                        'title' => $i['title'] ?? null,
                        'subtitle' => $i['subtitle'] ?? null,
                        'description' => $i['description'] ?? null,
                        'body_nodes' => $this->richText->toAst(is_string($i['body'] ?? null) ? $i['body'] : null),
                        'link_label' => $i['link_label'] ?? null,
                        'link_url' => $i['link_url'] ?? null,
                    ], array_filter(is_array($sec['items'] ?? null) ? $sec['items'] : [], fn (mixed $i): bool => is_array($i) && ($i['is_enabled'] ?? true)))),
                ];
            }

            return $this->previewResponse($request, [
                'page' => [
                    'id' => $page->id,
                    'title' => (string) ($attrs['title'] ?? $page->title),
                    'slug' => $page->slug,
                    'page_type' => $page->page_type->value,
                    'excerpt' => $attrs['excerpt'] ?? $page->excerpt,
                    'status' => $page->status->value,
                    'sections' => $sections,
                ],
                'previewMode' => $previewMode,
                'revisionNumber' => $revision->version_number,
                'homepagePreview' => null,
                'publicSite' => null,
            ]);
        }

        $page->load(['sections' => fn ($q) => $q->where('is_enabled', true)->with(['items' => fn ($iq) => $iq->where('is_enabled', true)])]);

        return $this->previewResponse($request, [
            'page' => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'page_type' => $page->page_type->value,
                'excerpt' => $page->excerpt,
                'status' => $page->status->value,
                'sections' => $page->sections->map(fn ($s): array => [
                    'section_key' => $s->section_key,
                    'section_type' => $s->section_type->value,
                    'eyebrow' => $s->eyebrow,
                    'heading' => $s->heading,
                    'subheading' => $s->subheading,
                    'description' => $s->description,
                    'body_nodes' => $this->richText->toAst($s->body),
                    'theme_variant' => $s->theme_variant->value,
                    'items' => $s->items->map(fn ($i): array => [
                        'item_type' => $i->item_type->value,
                        'title' => $i->title,
                        'subtitle' => $i->subtitle,
                        'description' => $i->description,
                        'body_nodes' => $this->richText->toAst($i->body),
                        'link_label' => $i->link_label,
                        'link_url' => $i->link_url,
                    ])->values()->all(),
                ])->values()->all(),
            ],
            'previewMode' => 'working_draft',
            'revisionNumber' => null,
            'homepagePreview' => null,
            'publicSite' => null,
        ]);
    }

    /** @param array<string, mixed> $props */
    private function previewResponse(Request $request, array $props): HttpResponse
    {
        $response = Inertia::render('admin/pages/preview', $props)->toResponse($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
