<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\PublicationStatus;
use App\Enums\ServiceDestination;
use App\Models\Admin;
use App\Models\Service;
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

class ServiceController
{
    public function __construct(
        private readonly ContentGraphService $graph,
        private readonly RichTextSanitizer $richText,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $services = Service::query()
            ->withCount(['industries', 'faqAssignments', 'portfolioProjects'])
            ->when($search !== '', fn (Builder $q) => $q->where('name', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%"))
            ->when($status !== '' && PublicationStatus::tryFrom($status) !== null, fn (Builder $q) => $q->where('status', $status))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Service $service): array => [
                'id' => $service->id,
                'name' => $service->name,
                'slug' => $service->slug,
                'destination_type' => $service->destination_type->value,
                'destination_url' => $service->destination_url,
                'is_featured' => $service->is_featured,
                'sort_order' => $service->sort_order,
                'status' => $service->status->value,
                'has_unpublished_changes' => $service->has_unpublished_changes,
                'industries_count' => (int) ($service->getAttribute('industries_count') ?? 0),
                'faqs_count' => (int) ($service->getAttribute('faq_assignments_count') ?? 0),
                'projects_count' => (int) ($service->getAttribute('portfolio_projects_count') ?? 0),
            ]);

        return Inertia::render('admin/services/index', [
            'services' => $services,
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
            'template_key' => ['nullable', 'string', 'max:80'],
            'is_featured' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        if ($slug === '' || Service::withTrashed()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'A service with this slug already exists.']);
        }

        $service = DB::transaction(function () use ($data, $slug, $admin): Service {
            $service = Service::create([
                'name' => trim((string) $data['name']),
                'slug' => $slug,
                'short_description' => $data['short_description'] ?? null,
                'introduction' => $data['introduction'] ?? null,
                'description' => $this->richText->sanitize($data['description'] ?? null),
                'eyebrow' => $data['eyebrow'] ?? null,
                'hero_heading' => $data['hero_heading'] ?? null,
                'hero_description' => $data['hero_description'] ?? null,
                'icon_key' => $data['icon_key'] ?? null,
                'template_key' => trim((string) ($data['template_key'] ?? 'service-detail')),
                'destination_type' => ServiceDestination::Detail,
                'destination_url' => null,
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'sort_order' => (int) ($data['sort_order'] ?? (Service::count() + 1)),
                'status' => PublicationStatus::Draft,
                'created_by_admin_id' => $admin->id,
                'updated_by_admin_id' => $admin->id,
            ]);

            $this->graph->createRevision($service, $admin, 'Created service draft');
            Audit::recordModel(AuditEvent::RecordCreated, 'services', $admin, $service, "Created service {$service->slug}");

            return $service;
        }, 3);

        return to_route('admin.services.show', $service)->with('admin_status', "Service '{$service->name}' created.");
    }

    public function update(Request $request, Service $service): RedirectResponse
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
            'template_key' => ['sometimes', 'nullable', 'string', 'max:80'],
            'is_featured' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
            'lock_version' => ['nullable', 'integer', 'min:1'],
            'related_service_ids' => ['sometimes', 'array'],
            'related_service_ids.*' => ['integer', 'distinct', Rule::exists('services', 'id')->whereNull('deleted_at')],
        ]);

        DB::transaction(function () use ($service, $data, $admin): void {
            /** @var Service $locked */
            $locked = Service::query()->whereKey($service->id)->lockForUpdate()->firstOrFail();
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
                'template_key' => ! empty($data['template_key']) ? trim((string) $data['template_key']) : $locked->template_key,
                'is_featured' => array_key_exists('is_featured', $data) ? (bool) $data['is_featured'] : $locked->is_featured,
                'sort_order' => array_key_exists('sort_order', $data) ? (int) $data['sort_order'] : $locked->sort_order,
            ]);

            if (array_key_exists('related_service_ids', $data)) {
                $sync = [];
                foreach (array_values($data['related_service_ids']) as $idx => $relId) {
                    $id = (int) $relId;
                    if ($id !== $locked->id) {
                        $sync[$id] = ['sort_order' => $idx];
                    }
                }
                $locked->relatedServices()->sync($sync);
            }

            $this->graph->touchWorkingDraft($locked, $admin);
            $this->graph->createRevision($locked->fresh() ?? $locked, $admin, 'Updated service working draft');
            Audit::recordModel(AuditEvent::RecordUpdated, 'services', $admin, $locked, "Updated service {$locked->slug}");
        }, 3);

        return to_route('admin.services.show', $service)->with('admin_status', 'Service working draft saved.');
    }
}
