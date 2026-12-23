<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\RecordStatus;
use App\Models\Admin;
use App\Models\Partner;
use App\Support\Admin\Audit;
use App\Support\Admin\EditorialPresenter;
use App\Support\SafeDestination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PartnerController
{
    public function __construct(
        private readonly EditorialPresenter $editorial,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $partners = Partner::query()
            ->with('mediaAssignments.mediaAsset.media')
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Partner $p): array => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'partner_type' => $p->partner_type,
                'description' => $p->description,
                'website_url' => $p->website_url,
                'status' => $p->status->value,
                'is_featured' => $p->is_featured,
                'is_public' => $p->is_public,
                'logo_approved' => $p->logo_publication_approved_at !== null && ! $p->logo_publication_approved_at->isFuture(),
                'logo_publication_approved_at' => $p->logo_publication_approved_at?->toIso8601String(),
                'media_assignments' => $this->editorial->presentMediaAssignments($p->mediaAssignments),
            ]);

        return Inertia::render('admin/partners/index', [
            'partners' => $partners,
            'filters' => ['search' => $search],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/'],
            'partner_type' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'website_url' => ['nullable', 'string', 'max:2048'],
            'status' => ['required', Rule::enum(RecordStatus::class)],
        ]);

        if (! empty($data['website_url']) && ! SafeDestination::external((string) $data['website_url'])) {
            throw ValidationException::withMessages(['website_url' => 'Website URL must use HTTPS.']);
        }

        $slug = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        if ($slug === '' || Partner::withTrashed()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'A partner with this slug already exists.']);
        }

        $partner = Partner::create([
            'name' => trim((string) $data['name']),
            'slug' => $slug,
            'partner_type' => $data['partner_type'] ?? null,
            'description' => $data['description'] ?? null,
            'website_url' => $data['website_url'] ?? null,
            'status' => $data['status'],
            'is_public' => false,
            'logo_publication_approved_at' => null,
        ]);

        Audit::recordModel(AuditEvent::RecordCreated, 'partners', $admin, $partner, "Created partner {$partner->slug}");

        return to_route('admin.partners.index')->with('admin_status', 'Partner created (private until logo approved).');
    }

    public function update(Request $request, Partner $partner): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'partner_type' => ['nullable', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'website_url' => ['nullable', 'string', 'max:2048'],
            'is_featured' => ['required', 'boolean'],
            'status' => ['required', Rule::enum(RecordStatus::class)],
        ]);

        if (! empty($data['website_url']) && ! SafeDestination::external((string) $data['website_url'])) {
            throw ValidationException::withMessages(['website_url' => 'Website URL must use HTTPS.']);
        }

        $partner->update($data);
        Audit::recordModel(AuditEvent::RecordUpdated, 'partners', $admin, $partner, "Updated partner {$partner->slug}");

        return to_route('admin.partners.index')->with('admin_status', 'Partner updated.');
    }

    public function approveLogo(Request $request, Partner $partner): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('partners.approve'), 403);

        $partner->update(['is_public' => true, 'logo_publication_approved_at' => now()]);
        Audit::recordModel(AuditEvent::ApprovalGranted, 'partners', $admin, $partner, "Approved partner logo {$partner->slug}", null, ['is_public' => true]);

        return to_route('admin.partners.index')->with('admin_status', 'Partner logo approved for public display.');
    }

    public function withdrawLogoApproval(Request $request, Partner $partner): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('partners.approve'), 403);

        $partner->update(['is_public' => false, 'logo_publication_approved_at' => null]);
        Audit::recordModel(AuditEvent::ApprovalWithdrawn, 'partners', $admin, $partner, "Withdrew partner logo approval {$partner->slug}", ['is_public' => true], ['is_public' => false]);

        return to_route('admin.partners.index')->with('admin_status', 'Partner logo approval withdrawn.');
    }
}
