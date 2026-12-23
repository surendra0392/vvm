<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\PageType;
use App\Enums\PublicationStatus;
use App\Enums\SectionItemType;
use App\Enums\SectionType;
use App\Enums\Theme;
use App\Models\Admin;
use App\Models\Faq;
use App\Models\Page;
use App\Models\ReusableBlock;
use App\Models\Testimonial;
use App\Policies\PagePolicy;
use App\Services\Editorial\ContentGraphService;
use App\Support\Admin\Audit;
use App\Support\Admin\EditorialPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PageController
{
    /** @var list<string> */
    public const array CORE_PAGE_TYPES = [
        'home', 'about', 'services', 'industries', 'portfolio', 'film-promotions', 'contact',
    ];

    public function __construct(
        private readonly ContentGraphService $graph,
        private readonly EditorialPresenter $editorial,
        private readonly PagePolicy $policy,
    ) {}

    public function index(Request $request): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $this->policy->viewAny($admin), 403);

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $pageType = trim((string) $request->query('page_type', ''));

        $pages = Page::query()
            ->withCount(['sections', 'revisions'])
            ->when($search !== '', fn (Builder $q) => $q->where(function (Builder $sub) use ($search): void {
                $sub->where('title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('internal_name', 'like', "%{$search}%");
            }))
            ->when($status !== '' && PublicationStatus::tryFrom($status) !== null, fn (Builder $q) => $q->where('status', $status))
            ->when($pageType !== '' && PageType::tryFrom($pageType) !== null, fn (Builder $q) => $q->where('page_type', $pageType))
            ->orderByRaw("CASE WHEN page_type = 'home' THEN 0 WHEN page_type = 'custom' THEN 2 ELSE 1 END")
            ->orderBy('title')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Page $page): array => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'page_type' => $page->page_type->value,
                'template_key' => $page->template_key,
                'status' => $page->status->value,
                'is_core' => in_array($page->page_type->value, self::CORE_PAGE_TYPES, true),
                'has_unpublished_changes' => $page->has_unpublished_changes,
                'published_at' => $page->published_at?->toIso8601String(),
                'sections_count' => (int) ($page->getAttribute('sections_count') ?? 0),
                'revisions_count' => (int) ($page->getAttribute('revisions_count') ?? 0),
                'updated_at' => $page->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/pages/index', [
            'pages' => $pages,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'page_type' => $pageType,
            ],
            'pageTypes' => array_map(fn (PageType $t): string => $t->value, PageType::cases()),
            'statuses' => array_map(fn (PublicationStatus $s): string => $s->value, PublicationStatus::cases()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $this->policy->create($admin), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/'],
            'internal_name' => ['nullable', 'string', 'max:255'],
            'page_type' => ['required', Rule::in(['custom', 'legal'])],
            'template_key' => ['required', 'string', 'max:80'],
            'excerpt' => ['nullable', 'string', 'max:2000'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['title']);
        if ($slug === '' || Page::withTrashed()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'A page with this slug already exists.']);
        }

        $page = DB::transaction(function () use ($data, $slug, $admin): Page {
            $page = Page::create([
                'title' => trim((string) $data['title']),
                'slug' => $slug,
                'internal_name' => $data['internal_name'] ?? null,
                'page_type' => $data['page_type'],
                'template_key' => trim((string) $data['template_key']),
                'excerpt' => $data['excerpt'] ?? null,
                'status' => PublicationStatus::Draft,
                'created_by_admin_id' => $admin->id,
                'updated_by_admin_id' => $admin->id,
            ]);

            $this->graph->createRevision($page, $admin, 'Initial page draft created');
            Audit::recordModel(AuditEvent::RecordCreated, 'pages', $admin, $page, "Created custom page {$page->slug}");

            return $page;
        }, 3);

        return to_route('admin.pages.show', $page)->with('admin_status', "Page '{$page->title}' created.");
    }

    public function show(Request $request, Page $page): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $this->policy->view($admin), 403);

        $page->load([
            'sections.items.mediaAssignments.mediaAsset.media',
            'sections.reusableBlocks:id,name,block_key,status',
            'sections.mediaAssignments.mediaAsset.media',
            'mediaAssignments.mediaAsset.media',
            'faqAssignments.faq:id,question,status',
            'testimonialAssignments.testimonial:id,author_name,organization_name,approval_status,status',
            'seo',
        ]);

        return Inertia::render('admin/pages/show', [
            'page' => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'internal_name' => $page->internal_name,
                'page_type' => $page->page_type->value,
                'template_key' => $page->template_key,
                'excerpt' => $page->excerpt,
                'status' => $page->status->value,
                'is_core' => in_array($page->page_type->value, self::CORE_PAGE_TYPES, true),
                'lock_version' => $page->lock_version,
                'has_unpublished_changes' => $page->has_unpublished_changes,
                'published_at' => $page->published_at?->toIso8601String(),
                'sections' => $page->sections->map(fn ($s): array => [
                    'id' => $s->id,
                    'section_key' => $s->section_key,
                    'section_type' => $s->section_type->value,
                    'internal_label' => $s->internal_label,
                    'eyebrow' => $s->eyebrow,
                    'heading' => $s->heading,
                    'subheading' => $s->subheading,
                    'description' => $s->description,
                    'body' => $s->body,
                    'layout_variant' => $s->layout_variant,
                    'theme_variant' => $s->theme_variant->value,
                    'sort_order' => $s->sort_order,
                    'is_enabled' => $s->is_enabled,
                    'lock_version' => $s->lock_version,
                    'reusable_block_ids' => $s->reusableBlocks->pluck('id')->all(),
                    'media_assignments' => $this->editorial->presentMediaAssignments($s->mediaAssignments),
                    'items' => $s->items->map(fn ($i): array => [
                        'id' => $i->id,
                        'item_type' => $i->item_type->value,
                        'title' => $i->title,
                        'subtitle' => $i->subtitle,
                        'description' => $i->description,
                        'body' => $i->body,
                        'icon_key' => $i->icon_key,
                        'link_label' => $i->link_label,
                        'link_url' => $i->link_url,
                        'sort_order' => $i->sort_order,
                        'is_enabled' => $i->is_enabled,
                        'media_assignments' => $this->editorial->presentMediaAssignments($i->mediaAssignments),
                    ])->values()->all(),
                ])->values()->all(),
                'media_assignments' => $this->editorial->presentMediaAssignments($page->mediaAssignments),
                'faq_ids' => $page->faqAssignments->pluck('faq_id')->all(),
                'testimonial_ids' => $page->testimonialAssignments->pluck('testimonial_id')->all(),
                'seo' => $page->seo ? [
                    'meta_title' => $page->seo->meta_title,
                    'meta_description' => $page->seo->meta_description,
                    'canonical_url' => $page->seo->canonical_url,
                    'og_title' => $page->seo->og_title,
                    'og_description' => $page->seo->og_description,
                    'og_image_media_asset_id' => $page->seo->og_image_media_asset_id,
                    'robots_index' => $page->seo->robots_index,
                    'robots_follow' => $page->seo->robots_follow,
                    'include_in_sitemap' => $page->seo->include_in_sitemap,
                ] : null,
            ],
            'editorial' => $this->editorial->context($page, $admin),
            'options' => [
                'sectionTypes' => array_map(fn (SectionType $t): string => $t->value, SectionType::cases()),
                'itemTypes' => array_map(fn (SectionItemType $t): string => $t->value, SectionItemType::cases()),
                'themes' => array_map(fn (Theme $t): string => $t->value, Theme::cases()),
                'faqs' => Faq::query()->orderBy('sort_order')->get(['id', 'question', 'status']),
                'testimonials' => Testimonial::query()->orderBy('sort_order')->get(['id', 'author_name', 'organization_name', 'approval_status', 'status']),
                'reusableBlocks' => ReusableBlock::query()->orderBy('name')->get(['id', 'name', 'block_key', 'status']),
            ],
        ]);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $this->policy->update($admin), 403);

        $isCore = in_array($page->page_type->value, self::CORE_PAGE_TYPES, true);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/'],
            'internal_name' => ['nullable', 'string', 'max:255'],
            'template_key' => ['required', 'string', 'max:80'],
            'excerpt' => ['nullable', 'string', 'max:2000'],
            'lock_version' => ['nullable', 'integer', 'min:1'],
            'faq_ids' => ['sometimes', 'array'],
            'faq_ids.*' => ['integer', 'distinct', Rule::exists('faqs', 'id')->whereNull('deleted_at')],
            'testimonial_ids' => ['sometimes', 'array'],
            'testimonial_ids.*' => ['integer', 'distinct', Rule::exists('testimonials', 'id')->whereNull('deleted_at')],
            'seo' => ['sometimes', 'nullable', 'array'],
            'seo.meta_title' => ['nullable', 'string', 'max:255'],
            'seo.meta_description' => ['nullable', 'string', 'max:500'],
            'seo.canonical_url' => ['nullable', 'string', 'max:2048'],
            'seo.og_title' => ['nullable', 'string', 'max:255'],
            'seo.og_description' => ['nullable', 'string', 'max:500'],
            'seo.og_image_media_asset_id' => ['nullable', 'integer', 'exists:media_assets,id'],
            'seo.robots_index' => ['sometimes', 'boolean'],
            'seo.robots_follow' => ['sometimes', 'boolean'],
            'seo.include_in_sitemap' => ['sometimes', 'boolean'],
        ]);

        if ($isCore && $data['slug'] !== $page->slug) {
            throw ValidationException::withMessages(['slug' => 'Core system page slugs are protected and cannot be renamed.']);
        }

        if (! $isCore && Page::withTrashed()->where('slug', $data['slug'])->whereKeyNot($page->id)->exists()) {
            throw ValidationException::withMessages(['slug' => 'Another page already uses this slug.']);
        }

        DB::transaction(function () use ($page, $data, $admin): void {
            /** @var Page $locked */
            $locked = Page::query()->whereKey($page->id)->lockForUpdate()->firstOrFail();
            $this->graph->assertLockVersion($locked, isset($data['lock_version']) ? (int) $data['lock_version'] : null);

            $locked->fill([
                'title' => trim((string) $data['title']),
                'slug' => trim((string) $data['slug']),
                'internal_name' => $data['internal_name'] ?? null,
                'template_key' => trim((string) $data['template_key']),
                'excerpt' => $data['excerpt'] ?? null,
            ])->save();

            if (array_key_exists('faq_ids', $data)) {
                $locked->faqAssignments()->delete();
                foreach (array_values($data['faq_ids']) as $idx => $faqId) {
                    $locked->faqAssignments()->create(['faq_id' => (int) $faqId, 'sort_order' => $idx]);
                }
            }

            if (array_key_exists('testimonial_ids', $data)) {
                $locked->testimonialAssignments()->delete();
                foreach (array_values($data['testimonial_ids']) as $idx => $testimonialId) {
                    $locked->testimonialAssignments()->create(['testimonial_id' => (int) $testimonialId, 'sort_order' => $idx]);
                }
            }

            if (isset($data['seo']) && is_array($data['seo'])) {
                $locked->seo()->updateOrCreate([], $data['seo']);
            }

            $this->graph->touchWorkingDraft($locked, $admin);
            $this->graph->createRevision($locked->fresh() ?? $locked, $admin, 'Updated page working draft');
            Audit::recordModel(AuditEvent::RecordUpdated, 'pages', $admin, $locked, "Saved working draft for page {$locked->slug}");
        }, 3);

        return to_route('admin.pages.show', $page)->with('admin_status', 'Working draft saved. Live published version remains unchanged until published.');
    }

    public function destroy(Request $request, Page $page): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $this->policy->delete($admin), 403);

        if (in_array($page->page_type->value, self::CORE_PAGE_TYPES, true)) {
            throw ValidationException::withMessages(['page' => 'Core system pages cannot be deleted.']);
        }

        $page->delete();
        Audit::recordModel(AuditEvent::RecordDeleted, 'pages', $admin, $page, "Deleted custom page {$page->slug}");

        return to_route('admin.pages.index')->with('admin_status', 'Custom page deleted.');
    }
}
