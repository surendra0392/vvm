<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\PublicationStatus;
use App\Models\Admin;
use App\Models\Industry;
use App\Services\Editorial\ContentGraphService;
use App\Services\RichText\RichTextSanitizer;
use App\Support\Admin\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class IndustryController
{
    public function __construct(
        private readonly ContentGraphService $graph,
        private readonly RichTextSanitizer $richText,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $industries = Industry::query()
            ->withCount(['services', 'portfolioProjects', 'faqAssignments'])
            ->when($search !== '', fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%"))
            ->when($status !== '' && PublicationStatus::tryFrom($status) !== null, fn (Builder $q) => $q->where('status', $status))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Industry $industry): array => [
                'id' => $industry->id,
                'name' => $industry->name,
                'slug' => $industry->slug,
                'is_featured' => $industry->is_featured,
                'sort_order' => $industry->sort_order,
                'status' => $industry->status->value,
                'has_unpublished_changes' => $industry->has_unpublished_changes,
                'services_count' => (int) ($industry->getAttribute('services_count') ?? 0),
                'projects_count' => (int) ($industry->getAttribute('portfolio_projects_count') ?? 0),
                'faqs_count' => (int) ($industry->getAttribute('faq_assignments_count') ?? 0),
            ]);

        return Inertia::render('admin/industries/index', [
            'industries' => $industries,
            'filters' => ['search' => $search, 'status' => $status],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'introduction' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:100000'],
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'hero_heading' => ['nullable', 'string', 'max:255'],
            'hero_description' => ['nullable', 'string', 'max:2000'],
            'icon_key' => ['nullable', 'string', 'max:80'],
            'is_featured' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        if ($slug === '' || Industry::withTrashed()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'An industry with this slug already exists.']);
        }

        $industry = DB::transaction(function () use ($data, $slug, $admin): Industry {
            $industry = Industry::create([
                'name' => trim((string) $data['name']),
                'slug' => $slug,
                'short_description' => $data['short_description'] ?? null,
                'introduction' => $data['introduction'] ?? null,
                'description' => $this->richText->sanitize($data['description'] ?? null),
                'eyebrow' => $data['eyebrow'] ?? null,
                'hero_heading' => $data['hero_heading'] ?? null,
                'hero_description' => $data['hero_description'] ?? null,
                'icon_key' => $data['icon_key'] ?? null,
                'template_key' => 'industry-detail',
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'sort_order' => (int) ($data['sort_order'] ?? (Industry::count() + 1)),
                'status' => PublicationStatus::Draft,
                'created_by_admin_id' => $admin->id,
                'updated_by_admin_id' => $admin->id,
            ]);

            $this->graph->createRevision($industry, $admin, 'Created industry draft');
            Audit::recordModel(AuditEvent::RecordCreated, 'industries', $admin, $industry, "Created industry {$industry->slug}");

            return $industry;
        }, 3);

        return to_route('admin.industries.show', $industry)->with('admin_status', "Industry '{$industry->name}' created.");
    }

    public function update(Request $request, Industry $industry): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'introduction' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:100000'],
            'eyebrow' => ['nullable', 'string', 'max:120'],
            'hero_heading' => ['nullable', 'string', 'max:255'],
            'hero_description' => ['nullable', 'string', 'max:2000'],
            'icon_key' => ['nullable', 'string', 'max:80'],
            'is_featured' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'lock_version' => ['nullable', 'integer', 'min:1'],
            'faq_ids' => ['sometimes', 'array'],
            'faq_ids.*' => ['integer', 'distinct', Rule::exists('faqs', 'id')->whereNull('deleted_at')],
        ]);

        DB::transaction(function () use ($industry, $data, $admin): void {
            /** @var Industry $locked */
            $locked = Industry::query()->whereKey($industry->id)->lockForUpdate()->firstOrFail();
            $this->graph->assertLockVersion($locked, isset($data['lock_version']) ? (int) $data['lock_version'] : null);

            $locked->update([
                'name' => trim((string) $data['name']),
                'short_description' => $data['short_description'] ?? null,
                'introduction' => $data['introduction'] ?? null,
                'description' => $this->richText->sanitize($data['description'] ?? null),
                'eyebrow' => $data['eyebrow'] ?? null,
                'hero_heading' => $data['hero_heading'] ?? null,
                'hero_description' => $data['hero_description'] ?? null,
                'icon_key' => $data['icon_key'] ?? null,
                'is_featured' => (bool) $data['is_featured'],
                'sort_order' => (int) $data['sort_order'],
            ]);

            if (array_key_exists('faq_ids', $data)) {
                $locked->faqAssignments()->delete();
                foreach (array_values($data['faq_ids']) as $idx => $faqId) {
                    $locked->faqAssignments()->create(['faq_id' => (int) $faqId, 'sort_order' => $idx]);
                }
            }

            $this->graph->touchWorkingDraft($locked, $admin);
            $this->graph->createRevision($locked->fresh() ?? $locked, $admin, 'Updated industry working draft');
            Audit::recordModel(AuditEvent::RecordUpdated, 'industries', $admin, $locked, "Updated industry {$locked->slug}");
        }, 3);

        return to_route('admin.industries.show', $industry)->with('admin_status', 'Industry working draft saved.');
    }
}
