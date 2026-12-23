<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\SectionItemType;
use App\Enums\SectionType;
use App\Enums\Theme;
use App\Models\Admin;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\ReusableBlock;
use App\Services\Editorial\ContentGraphService;
use App\Services\RichText\RichTextSanitizer;
use App\Support\Admin\Audit;
use App\Support\Admin\EditorialPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SectionController
{
    public function __construct(
        private readonly ContentGraphService $graph,
        private readonly RichTextSanitizer $richText,
        private readonly EditorialPresenter $editorial,
    ) {}

    public function index(Request $request, Page $page): Response
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $page->load([
            'sections.items.mediaAssignments.mediaAsset.media',
            'sections.reusableBlocks:id,name,block_key,status',
            'sections.mediaAssignments.mediaAsset.media',
        ]);

        return Inertia::render('admin/pages/sections', [
            'page' => [
                'id' => $page->id,
                'title' => $page->title,
                'slug' => $page->slug,
                'page_type' => $page->page_type->value,
                'status' => $page->status->value,
                'lock_version' => $page->lock_version,
                'sections' => $page->sections->map(fn (PageSection $s): array => [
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
            ],
            'options' => [
                'sectionTypes' => array_map(fn (SectionType $t): string => $t->value, SectionType::cases()),
                'itemTypes' => array_map(fn (SectionItemType $t): string => $t->value, SectionItemType::cases()),
                'themes' => array_map(fn (Theme $t): string => $t->value, Theme::cases()),
                'reusableBlocks' => ReusableBlock::query()->orderBy('name')->get(['id', 'name', 'block_key', 'status']),
            ],
        ]);
    }

    public function store(Request $request, Page $page): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'section_key' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9_-]+$/'],
            'section_type' => ['required', Rule::enum(SectionType::class)],
            'internal_label' => ['nullable', 'string', 'max:255'],
            'eyebrow' => ['nullable', 'string', 'max:255'],
            'heading' => ['nullable', 'string', 'max:255'],
            'subheading' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:4000'],
            'body' => ['nullable', 'string', 'max:204800'],
            'layout_variant' => ['nullable', 'string', 'max:80'],
            'theme_variant' => ['nullable', Rule::enum(Theme::class)],
            'is_enabled' => ['sometimes', 'boolean'],
            'lock_version' => ['nullable', 'integer', 'min:1'],
        ]);

        if ($page->sections()->where('section_key', $data['section_key'])->exists()) {
            throw ValidationException::withMessages(['section_key' => 'This page already has a section with that key.']);
        }

        DB::transaction(function () use ($page, $data, $admin): void {
            /** @var Page $lockedPage */
            $lockedPage = Page::query()->whereKey($page->id)->lockForUpdate()->firstOrFail();
            $this->graph->assertLockVersion($lockedPage, isset($data['lock_version']) ? (int) $data['lock_version'] : null);

            $section = $lockedPage->sections()->create([
                'section_key' => trim((string) $data['section_key']),
                'section_type' => $data['section_type'],
                'internal_label' => ! empty($data['internal_label']) ? trim((string) $data['internal_label']) : Str::headline((string) $data['section_key']),
                'eyebrow' => $data['eyebrow'] ?? null,
                'heading' => $data['heading'] ?? null,
                'subheading' => $data['subheading'] ?? null,
                'description' => $data['description'] ?? null,
                'body' => $this->richText->sanitize($data['body'] ?? null),
                'layout_variant' => $data['layout_variant'] ?? null,
                'theme_variant' => $data['theme_variant'] ?? Theme::Default->value,
                'is_enabled' => (bool) ($data['is_enabled'] ?? true),
                'sort_order' => ((int) $lockedPage->sections()->max('sort_order')) + 1,
            ]);

            $this->graph->touchWorkingDraft($lockedPage, $admin);
            Audit::recordModel(AuditEvent::RecordCreated, 'sections', $admin, $section, "Added section {$section->section_key} to page {$lockedPage->slug}");
        }, 3);

        return back()->with('admin_status', 'Section added to working draft.');
    }

    public function update(Request $request, Page $page, PageSection $section): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        abort_unless($section->page_id === $page->id, 404);

        $data = $request->validate([
            'section_type' => ['required', Rule::enum(SectionType::class)],
            'internal_label' => ['required', 'string', 'max:255'],
            'eyebrow' => ['nullable', 'string', 'max:255'],
            'heading' => ['nullable', 'string', 'max:255'],
            'subheading' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:4000'],
            'body' => ['nullable', 'string', 'max:204800'],
            'layout_variant' => ['nullable', 'string', 'max:80'],
            'theme_variant' => ['required', Rule::enum(Theme::class)],
            'is_enabled' => ['required', 'boolean'],
            'lock_version' => ['nullable', 'integer', 'min:1'],
            'reusable_block_ids' => ['sometimes', 'array'],
            'reusable_block_ids.*' => ['integer', 'distinct', Rule::exists('reusable_blocks', 'id')->whereNull('deleted_at')],
            'items' => ['sometimes', 'array'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.item_type' => ['required', Rule::enum(SectionItemType::class)],
            'items.*.title' => ['nullable', 'string', 'max:255'],
            'items.*.subtitle' => ['nullable', 'string', 'max:255'],
            'items.*.description' => ['nullable', 'string', 'max:2000'],
            'items.*.body' => ['nullable', 'string', 'max:50000'],
            'items.*.icon_key' => ['nullable', 'string', 'max:80'],
            'items.*.link_label' => ['nullable', 'string', 'max:120'],
            'items.*.link_url' => ['nullable', 'string', 'max:2048'],
            'items.*.is_enabled' => ['sometimes', 'boolean'],
        ]);

        // Validate every CTA link before opening transaction.
        foreach ($data['items'] ?? [] as $idx => $itemRow) {
            if (! empty($itemRow['link_url']) && ! $this->richText->isSafeHref((string) $itemRow['link_url'])) {
                throw ValidationException::withMessages(["items.{$idx}.link_url" => 'Use an internal path, HTTPS URL, mailto, tel, or section anchor.']);
            }
        }

        DB::transaction(function () use ($page, $section, $data, $admin): void {
            /** @var PageSection $lockedSection */
            $lockedSection = PageSection::query()->whereKey($section->id)->where('page_id', $page->id)->lockForUpdate()->firstOrFail();
            $this->graph->assertLockVersion($lockedSection, isset($data['lock_version']) ? (int) $data['lock_version'] : null);

            $lockedSection->update([
                'section_type' => $data['section_type'],
                'internal_label' => trim((string) $data['internal_label']),
                'eyebrow' => $data['eyebrow'] ?? null,
                'heading' => $data['heading'] ?? null,
                'subheading' => $data['subheading'] ?? null,
                'description' => $data['description'] ?? null,
                'body' => $this->richText->sanitize($data['body'] ?? null),
                'layout_variant' => $data['layout_variant'] ?? null,
                'theme_variant' => $data['theme_variant'],
                'is_enabled' => (bool) $data['is_enabled'],
                'lock_version' => $lockedSection->lock_version + 1,
            ]);

            if (array_key_exists('reusable_block_ids', $data)) {
                $sync = [];
                foreach (array_values($data['reusable_block_ids']) as $idx => $blockId) {
                    $sync[(int) $blockId] = ['sort_order' => $idx];
                }
                $lockedSection->reusableBlocks()->sync($sync);
            }

            if (array_key_exists('items', $data)) {
                $keepIds = [];
                foreach (array_values($data['items']) as $idx => $itemRow) {
                    $payload = [
                        'item_type' => $itemRow['item_type'],
                        'title' => $itemRow['title'] ?? null,
                        'subtitle' => $itemRow['subtitle'] ?? null,
                        'description' => $itemRow['description'] ?? null,
                        'body' => $this->richText->sanitize($itemRow['body'] ?? null),
                        'icon_key' => $itemRow['icon_key'] ?? null,
                        'link_label' => $itemRow['link_label'] ?? null,
                        'link_url' => ! empty($itemRow['link_url']) ? trim((string) $itemRow['link_url']) : null,
                        'sort_order' => $idx,
                        'is_enabled' => (bool) ($itemRow['is_enabled'] ?? true),
                    ];

                    if (! empty($itemRow['id'])) {
                        $existing = $lockedSection->items()->whereKey((int) $itemRow['id'])->first();
                        if ($existing !== null) {
                            $existing->update($payload + ['lock_version' => $existing->lock_version + 1]);
                            $keepIds[] = $existing->id;

                            continue;
                        }
                    }

                    $created = $lockedSection->items()->create($payload);
                    $keepIds[] = $created->id;
                }

                $lockedSection->items()->whereNotIn('id', $keepIds === [] ? [0] : $keepIds)->delete();
            }

            $this->graph->touchWorkingDraft($page->fresh() ?? $page, $admin);
            Audit::recordModel(AuditEvent::RecordUpdated, 'sections', $admin, $lockedSection, "Updated section {$lockedSection->section_key}");
        }, 3);

        return back()->with('admin_status', 'Section working draft updated.');
    }

    public function reorder(Request $request, Page $page): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'section_ids' => ['required', 'array', 'min:1'],
            'section_ids.*' => ['integer', 'distinct'],
        ]);

        DB::transaction(function () use ($page, $data, $admin): void {
            $ownedIds = $page->sections()->pluck('id')->all();
            foreach (array_values($data['section_ids']) as $index => $secId) {
                $id = (int) $secId;
                abort_unless(in_array($id, $ownedIds, true), 404);
                PageSection::query()->where('page_id', $page->id)->whereKey($id)->update(['sort_order' => $index]);
            }

            $this->graph->touchWorkingDraft($page->fresh() ?? $page, $admin);
            Audit::recordModel(AuditEvent::RecordUpdated, 'sections', $admin, $page, "Reordered sections for page {$page->slug}");
        }, 3);

        return back()->with('admin_status', 'Section order updated.');
    }

    public function duplicate(Request $request, Page $page, PageSection $section): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        abort_unless($section->page_id === $page->id, 404);

        DB::transaction(function () use ($page, $section, $admin): void {
            $baseKey = $section->section_key.'-copy';
            $key = $baseKey;
            $n = 2;
            while ($page->sections()->where('section_key', $key)->exists()) {
                $key = $baseKey.'-'.$n++;
            }

            $copy = $section->replicate(['lock_version']);
            $copy->section_key = $key;
            $copy->internal_label = $section->internal_label.' (Copy)';
            $copy->sort_order = max(0, ((int) $page->sections()->max('sort_order')) + 1);
            $copy->save();

            foreach ($section->items()->get() as $item) {
                $itemCopy = $item->replicate(['lock_version']);
                $itemCopy->page_section_id = $copy->id;
                $itemCopy->save();
            }

            $this->graph->touchWorkingDraft($page->fresh() ?? $page, $admin);
            Audit::recordModel(AuditEvent::RecordCreated, 'sections', $admin, $copy, "Duplicated section {$section->section_key} as {$copy->section_key}");
        }, 3);

        return back()->with('admin_status', 'Section duplicated.');
    }

    public function destroy(Request $request, Page $page, PageSection $section): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);
        abort_unless($section->page_id === $page->id, 404);

        DB::transaction(function () use ($page, $section, $admin): void {
            $key = $section->section_key;
            foreach ($section->items as $item) {
                $item->mediaAssignments()->delete();
            }
            $section->mediaAssignments()->delete();
            $section->reusableBlocks()->detach();
            $section->delete();

            $this->graph->touchWorkingDraft($page->fresh() ?? $page, $admin);
            Audit::recordModel(AuditEvent::RecordDeleted, 'sections', $admin, $page, "Removed section {$key} from page {$page->slug}");
        }, 3);

        return back()->with('admin_status', 'Section removed from working draft.');
    }
}
