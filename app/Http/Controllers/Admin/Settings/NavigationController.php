<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Enums\ServiceDestination;
use App\Models\Admin;
use App\Models\Industry;
use App\Models\Menu;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Services\Settings\NavigationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class NavigationController
{
    public function __construct(
        private readonly NavigationService $navigation,
    ) {}

    public function index(): Response
    {
        $menus = Menu::query()
            ->with(['items' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->orderBy('id')
            ->get()
            ->map(fn (Menu $menu): array => [
                'id' => $menu->id,
                'name' => $menu->name,
                'menu_key' => $menu->menu_key,
                'location' => $menu->location->value,
                'is_active' => $menu->is_active,
                'has_unpublished_changes' => $menu->has_unpublished_changes,
                'published_at' => $menu->published_at?->toIso8601String(),
                'live_items' => $this->navigation->serializeLiveItems($menu),
                'working_items' => is_array($menu->draft_items)
                    ? $menu->draft_items
                    : $this->navigation->serializeLiveItems($menu),
            ])
            ->values()
            ->all();

        return Inertia::render('admin/settings/navigation', [
            'menus' => $menus,
            'targets' => [
                'pages' => Page::query()->orderBy('title')->get(['id', 'title', 'slug', 'page_type', 'status']),
                'services' => Service::query()->ordered()->get(['id', 'name', 'slug', 'destination_type', 'status'])->map(fn (Service $s): array => [
                    'id' => $s->id,
                    'title' => $s->name,
                    'slug' => $s->slug,
                    'status' => $s->status->value,
                    'is_dedicated_film' => $s->destination_type === ServiceDestination::DedicatedPage,
                ]),
                'industries' => Industry::query()->ordered()->get(['id', 'name', 'slug', 'status'])->map(fn (Industry $i): array => [
                    'id' => $i->id,
                    'title' => $i->name,
                    'slug' => $i->slug,
                    'status' => $i->status->value,
                ]),
                'portfolioProjects' => PortfolioProject::query()->ordered()->get(['id', 'title', 'slug', 'status', 'confidentiality_level']),
            ],
        ]);
    }

    public function saveDraft(Request $request, Menu $menu): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('navigation.update'), 403);

        $data = $request->validate([
            'items' => ['required', 'array'],
        ]);

        $this->navigation->saveDraft($menu, $data['items'], $admin);

        return back()->with('admin_status', "Working navigation draft saved for {$menu->name}. Publish when ready for live header/footer update.");
    }

    public function publish(Request $request, Menu $menu): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('navigation.update'), 403);

        $this->navigation->publishDraft($menu, $admin);

        return back()->with('admin_status', "{$menu->name} menu published and public navigation cache refreshed.");
    }

    public function discard(Request $request, Menu $menu): RedirectResponse
    {
        $admin = $request->user('admin');
        abort_unless($admin instanceof Admin && $admin->hasPermission('navigation.update'), 403);

        $this->navigation->discardDraft($menu, $admin);

        return back()->with('admin_status', "Discarded unpublished navigation draft changes for {$menu->name}.");
    }
}
