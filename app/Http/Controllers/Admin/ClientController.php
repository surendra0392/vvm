<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\RecordStatus;
use App\Models\Admin;
use App\Models\Client;
use App\Models\Industry;
use App\Support\Admin\Audit;
use App\Support\SafeDestination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ClientController
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $clients = Client::query()
            ->with('industry:id,name')
            ->withCount(['portfolioProjects', 'filmCampaigns', 'testimonials'])
            ->when($search !== '', fn (Builder $q) => $q->where('name', 'like', "%{$search}%"))
            ->when($status !== '' && RecordStatus::tryFrom($status) !== null, fn (Builder $q) => $q->where('status', $status))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Client $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'industry_name' => $c->industry?->name,
                'status' => $c->status->value,
                'is_public' => $c->is_public,
                'is_featured' => $c->is_featured,
                'logo_approved' => $c->logo_publication_approved_at !== null && ! $c->logo_publication_approved_at->isFuture(),
                'projects_count' => (int) ($c->getAttribute('portfolio_projects_count') ?? 0),
                'campaigns_count' => (int) ($c->getAttribute('film_campaigns_count') ?? 0),
                'testimonials_count' => (int) ($c->getAttribute('testimonials_count') ?? 0),
            ]);

        return Inertia::render('admin/clients/index', [
            'clients' => $clients,
            'industries' => Industry::query()->orderBy('sort_order')->get(['id', 'name']),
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
            'industry_id' => ['nullable', 'integer', Rule::exists('industries', 'id')->whereNull('deleted_at')],
            'website_url' => ['nullable', 'string', 'max:2048'],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(RecordStatus::class)],
        ]);

        if (! empty($data['website_url']) && ! SafeDestination::external((string) $data['website_url'])) {
            throw ValidationException::withMessages(['website_url' => 'Website URL must use HTTPS.']);
        }

        $slug = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        if ($slug === '' || Client::withTrashed()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'A client with this slug already exists.']);
        }

        // New clients ALWAYS default to private until explicit logo/public display approval!
        $client = Client::create([
            'name' => trim((string) $data['name']),
            'slug' => $slug,
            'short_description' => $data['short_description'] ?? null,
            'industry_id' => $data['industry_id'] ?? null,
            'website_url' => $data['website_url'] ?? null,
            'location' => $data['location'] ?? null,
            'status' => $data['status'],
            'is_public' => false,
            'logo_publication_approved_at' => null,
        ]);

        Audit::recordModel(AuditEvent::RecordCreated, 'clients', $admin, $client, "Created client {$client->slug}");

        return to_route('admin.clients.show', $client)->with('admin_status', "Client '{$client->name}' created (private by default).");
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin, 401);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'industry_id' => ['nullable', 'integer', Rule::exists('industries', 'id')->whereNull('deleted_at')],
            'website_url' => ['nullable', 'string', 'max:2048'],
            'location' => ['nullable', 'string', 'max:255'],
            'is_featured' => ['required', 'boolean'],
            'status' => ['required', Rule::enum(RecordStatus::class)],
        ]);

        if (! empty($data['website_url']) && ! SafeDestination::external((string) $data['website_url'])) {
            throw ValidationException::withMessages(['website_url' => 'Website URL must use HTTPS.']);
        }

        $client->update([
            'name' => trim((string) $data['name']),
            'short_description' => $data['short_description'] ?? null,
            'industry_id' => $data['industry_id'] ?? null,
            'website_url' => $data['website_url'] ?? null,
            'location' => $data['location'] ?? null,
            'is_featured' => (bool) $data['is_featured'],
            'status' => $data['status'],
        ]);

        Audit::recordModel(AuditEvent::RecordUpdated, 'clients', $admin, $client, "Updated client {$client->slug}");

        return to_route('admin.clients.show', $client)->with('admin_status', 'Client details updated.');
    }

    public function approveLogo(Request $request, Client $client): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('clients.approve'), 403);

        $client->update([
            'is_public' => true,
            'logo_publication_approved_at' => now(),
        ]);

        Audit::recordModel(AuditEvent::ApprovalGranted, 'clients', $admin, $client, "Approved public display for client {$client->slug}", null, ['is_public' => true]);

        return to_route('admin.clients.show', $client)->with('admin_status', 'Client logo publication approved.');
    }

    public function withdrawLogoApproval(Request $request, Client $client): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('clients.approve'), 403);

        $client->update([
            'is_public' => false,
            'logo_publication_approved_at' => null,
        ]);

        Audit::recordModel(AuditEvent::ApprovalWithdrawn, 'clients', $admin, $client, "Withdrew public display approval for client {$client->slug}", ['is_public' => true], ['is_public' => false]);

        return to_route('admin.clients.show', $client)->with('admin_status', 'Client public display approval withdrawn immediately.');
    }
}
