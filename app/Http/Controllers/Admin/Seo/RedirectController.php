<?php

namespace App\Http\Controllers\Admin\Seo;

use App\Models\Admin;
use App\Models\Redirect;
use App\Services\Seo\RedirectService;
use App\Support\SafeDestination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class RedirectController
{
    public function __construct(
        private readonly RedirectService $redirects,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $items = Redirect::query()
            ->when($search !== '', fn ($q) => $q->where(function ($sub) use ($search): void {
                $sub->where('source_path', 'like', "%{$search}%")
                    ->orWhere('destination', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            }))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Redirect $r): array => [
                'id' => $r->id,
                'source_path' => $r->source_path,
                'destination' => $r->destination,
                'status_code' => $r->status_code,
                'description' => $r->description,
                'is_active' => $r->is_active,
                'hit_count' => $r->hit_count,
                'last_hit_at' => $r->last_hit_at?->toIso8601String(),
                'updated_at' => $r->updated_at?->toIso8601String(),
            ]);

        return Inertia::render('admin/seo/redirects', [
            'redirects' => $items,
            'chains' => $this->redirects->detectChains(),
            'reservedPrefixes' => RedirectService::RESERVED_PREFIXES,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('redirects.create'), 403);

        $data = $request->validate([
            'source_path' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:2048'],
            'status_code' => ['required', 'integer', 'in:301,302'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $allowExternal = SafeDestination::external((string) $data['destination']) && $admin->hasPermission('seo.indexing.manage');
        $this->redirects->create($data, $admin, $allowExternal);

        return back()->with('admin_status', 'URL redirect created cleanly.');
    }

    public function update(Request $request, Redirect $redirect): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('redirects.update'), 403);

        $data = $request->validate([
            'source_path' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:2048'],
            'status_code' => ['required', 'integer', 'in:301,302'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ]);

        $allowExternal = SafeDestination::external((string) $data['destination']) && $admin->hasPermission('seo.indexing.manage');
        $this->redirects->update($redirect, $data, $admin, $allowExternal);

        return back()->with('admin_status', 'URL redirect updated.');
    }

    public function destroy(Request $request, Redirect $redirect): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('redirects.delete'), 403);

        $this->redirects->delete($redirect, $admin);

        return back()->with('admin_status', 'URL redirect deleted.');
    }
}
