<?php

namespace App\Services\Settings;

use App\Enums\AuditEvent;
use App\Enums\LinkTarget;
use App\Enums\MenuLinkType;
use App\Enums\PublicationStatus;
use App\Enums\ServiceDestination;
use App\Models\Admin;
use App\Models\Industry;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Services\Seo\CanonicalUrlResolver;
use App\Services\Seo\PublicCacheInvalidator;
use App\Support\Admin\Audit;
use App\Support\SafeDestination;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Throwable;

final class NavigationService
{
    public function __construct(
        private readonly CanonicalUrlResolver $canonical,
        private readonly PublicCacheInvalidator $cacheInvalidator,
    ) {}

    /**
     * Resolves cached published menus from the database while keeping core canonical rules intact.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function resolvePublicMenus(): array
    {
        if (! Schema::hasTable('menus')) {
            return [];
        }

        return Cache::remember(PublicCacheInvalidator::KEY_PUBLIC_NAVIGATION, now()->addMinutes(30), function (): array {
            $out = [];
            try {
                $menus = Menu::query()
                    ->active()
                    ->with(['items' => fn ($q) => $q->enabled()->with('linkable')])
                    ->get();
            } catch (Throwable) {
                return [];
            }

            foreach ($menus as $menu) {
                $resolved = [];
                foreach ($menu->items as $item) {
                    if ($item->parent_id !== null) {
                        continue;
                    }
                    $entry = $this->projectPublicItem($item, $menu->items);
                    if ($entry !== null) {
                        $resolved[] = $entry;
                    }
                }
                $out[$menu->location->value] = $resolved;
            }

            return $out;
        });
    }

    /**
     * @param  iterable<int, MenuItem>  $allItems
     * @return array<string, mixed>|null
     */
    private function projectPublicItem(MenuItem $item, iterable $allItems): ?array
    {
        $resolvedTarget = $this->resolveTargetHref($item->link_type, $item->linkable, $item->url);
        if ($resolvedTarget === null) {
            return null;
        }

        $children = [];
        foreach ($allItems as $candidate) {
            if ($candidate->parent_id === $item->id && $candidate->is_enabled) {
                $childTarget = $this->resolveTargetHref($candidate->link_type, $candidate->linkable, $candidate->url);
                if ($childTarget !== null) {
                    $children[] = [
                        'id' => $candidate->id,
                        'label' => $candidate->label,
                        'href' => $childTarget['href'],
                        'available' => $childTarget['available'],
                        'target' => $candidate->target->value,
                        'rel' => $candidate->rel,
                        'icon_key' => $candidate->icon_key,
                    ];
                }
            }
        }

        return [
            'id' => $item->id,
            'key' => $resolvedTarget['key'],
            'label' => $item->label,
            'href' => $resolvedTarget['href'],
            'route_name' => $resolvedTarget['route_name'],
            'available' => $resolvedTarget['available'],
            'target' => $item->target->value,
            'rel' => $item->rel,
            'icon_key' => $item->icon_key,
            'children' => $children,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public function saveDraft(Menu $menu, array $items, Admin $actor): array
    {
        $validated = $this->validateMenuItemsTree($items);

        DB::transaction(function () use ($menu, $validated, $actor): void {
            /** @var Menu $locked */
            $locked = Menu::query()->whereKey($menu->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill([
                'draft_items' => $validated,
                'has_unpublished_changes' => true,
            ])->save();

            Audit::recordModel(
                AuditEvent::RecordUpdated,
                'navigation',
                $actor,
                $locked,
                "Saved working navigation draft for {$locked->name} (".count($validated).' top-level/nested items)',
            );
        }, 3);

        return $validated;
    }

    public function discardDraft(Menu $menu, Admin $actor): void
    {
        DB::transaction(function () use ($menu, $actor): void {
            /** @var Menu $locked */
            $locked = Menu::query()->whereKey($menu->id)->lockForUpdate()->firstOrFail();
            $locked->forceFill([
                'draft_items' => null,
                'has_unpublished_changes' => false,
            ])->save();

            Audit::recordModel(
                AuditEvent::RecordRestored,
                'navigation',
                $actor,
                $locked,
                "Discarded working navigation draft for {$locked->name}",
            );
        }, 3);
    }

    public function publishDraft(Menu $menu, Admin $actor): Menu
    {
        return DB::transaction(function () use ($menu, $actor): Menu {
            /** @var Menu $locked */
            $locked = Menu::query()->whereKey($menu->id)->lockForUpdate()->firstOrFail();
            $source = is_array($locked->draft_items)
                ? $this->validateMenuItemsTree(array_values($locked->draft_items))
                : $this->serializeLiveItems($locked);

            $locked->items()->delete();

            // Two-pass insert: parents first, then optional 1-level children with valid menu_id + parent_id ownership.
            $clientToDbId = [];
            $parents = array_values(array_filter($source, static fn (array $r): bool => ($r['parent_client_id'] ?? null) === null));
            $children = array_values(array_filter($source, static fn (array $r): bool => ($r['parent_client_id'] ?? null) !== null));

            foreach ($parents as $idx => $item) {
                $created = $locked->items()->create([
                    'parent_id' => null,
                    'label' => $item['label'],
                    'link_type' => $item['link_type'],
                    'linkable_type' => $item['linkable_type'],
                    'linkable_id' => $item['linkable_id'],
                    'url' => $item['url'],
                    'icon_key' => $item['icon_key'],
                    'css_variant' => null,
                    'target' => $item['target'],
                    'rel' => $item['target'] === '_blank' ? 'noopener noreferrer' : null,
                    'sort_order' => $idx + 1,
                    'is_enabled' => $item['is_enabled'],
                ]);
                if (is_string($item['client_id']) && $item['client_id'] !== '') {
                    $clientToDbId[$item['client_id']] = $created->id;
                }
            }

            foreach ($children as $idx => $item) {
                $parentId = $clientToDbId[(string) $item['parent_client_id']] ?? null;
                $locked->items()->create([
                    'parent_id' => $parentId,
                    'label' => $item['label'],
                    'link_type' => $item['link_type'],
                    'linkable_type' => $item['linkable_type'],
                    'linkable_id' => $item['linkable_id'],
                    'url' => $item['url'],
                    'icon_key' => $item['icon_key'],
                    'css_variant' => null,
                    'target' => $item['target'],
                    'rel' => $item['target'] === '_blank' ? 'noopener noreferrer' : null,
                    'sort_order' => $idx + 1,
                    'is_enabled' => $item['is_enabled'],
                ]);
            }

            $locked->forceFill([
                'draft_items' => null,
                'has_unpublished_changes' => false,
                'published_at' => now(),
                'published_by_admin_id' => $actor->id,
            ])->save();

            Audit::recordModel(
                AuditEvent::ContentPublished,
                'navigation',
                $actor,
                $locked,
                "Published menu configuration for {$locked->name}",
                null,
                ['items_count' => count($source)],
            );

            DB::afterCommit(fn () => $this->cacheInvalidator->forgetNavigation());

            return $locked->fresh('items') ?? $locked;
        }, 3);
    }

    /** @return list<array<string, mixed>> */
    public function serializeLiveItems(Menu $menu): array
    {
        $items = $menu->items()->orderBy('sort_order')->orderBy('id')->get();
        $out = [];
        foreach ($items as $item) {
            $out[] = [
                'client_id' => 'item-'.$item->id,
                'parent_client_id' => $item->parent_id !== null ? 'item-'.$item->parent_id : null,
                'label' => $item->label,
                'link_type' => $item->link_type->value,
                'linkable_type' => $item->linkable_type,
                'linkable_id' => $item->linkable_id,
                'url' => $item->url,
                'icon_key' => $item->icon_key,
                'target' => $item->target->value,
                'sort_order' => $item->sort_order,
                'is_enabled' => (bool) $item->is_enabled,
            ];
        }

        return $out;
    }

    /**
     * @param  list<mixed>  $rawItems
     * @return list<array<string, mixed>>
     */
    private function validateMenuItemsTree(array $rawItems): array
    {
        $normalized = [];
        $seenClientIds = [];

        foreach ($rawItems as $idx => $raw) {
            if (! is_array($raw)) {
                continue;
            }
            $clientId = trim((string) ($raw['client_id'] ?? 'item-'.($idx + 1)));
            $parentClientId = isset($raw['parent_client_id']) && trim((string) $raw['parent_client_id']) !== ''
                ? trim((string) $raw['parent_client_id'])
                : null;
            $label = trim(strip_tags((string) ($raw['label'] ?? '')));
            if ($label === '') {
                throw ValidationException::withMessages(["items.{$idx}.label" => 'Navigation item label is required.']);
            }
            if (in_array($clientId, $seenClientIds, true)) {
                throw ValidationException::withMessages(["items.{$idx}.client_id" => 'Duplicate navigation item identifier.']);
            }
            if ($parentClientId === $clientId) {
                throw ValidationException::withMessages(["items.{$idx}.parent_client_id" => 'A navigation item cannot be its own parent.']);
            }

            $linkType = MenuLinkType::tryFrom((string) ($raw['link_type'] ?? ''));
            if ($linkType === null) {
                throw ValidationException::withMessages(["items.{$idx}.link_type" => 'Unsupported link type.']);
            }

            $target = LinkTarget::tryFrom((string) ($raw['target'] ?? '_self')) ?? LinkTarget::Self;
            $linkableType = null;
            $linkableId = null;
            $url = null;

            $expectedTarget = match ($linkType) {
                MenuLinkType::InternalPage => ['page', Page::class],
                MenuLinkType::Service => ['service', Service::class],
                MenuLinkType::Industry => ['industry', Industry::class],
                MenuLinkType::PortfolioProject => ['portfolio-project', PortfolioProject::class],
                default => null,
            };

            if ($expectedTarget !== null) {
                [$expectedAlias, $modelClass] = $expectedTarget;
                $targetId = (int) ($raw['linkable_id'] ?? 0);
                if ($targetId <= 0 || ! $modelClass::query()->whereKey($targetId)->exists()) {
                    throw ValidationException::withMessages(["items.{$idx}.linkable_id" => 'Selected destination record does not exist.']);
                }
                $linkableType = $expectedAlias;
                $linkableId = $targetId;
            } else {
                $rawUrl = trim((string) ($raw['url'] ?? ''));
                if ($linkType === MenuLinkType::InternalUrl) {
                    if (str_starts_with($rawUrl, '/admin') || str_starts_with($rawUrl, '/login') || str_starts_with($rawUrl, '/register')) {
                        throw ValidationException::withMessages(["items.{$idx}.url" => 'Public navigation cannot link to protected admin or disabled auth routes.']);
                    }
                    if (! SafeDestination::internal($rawUrl) && ! str_starts_with($rawUrl, 'mailto:') && ! str_starts_with($rawUrl, 'tel:') && ! str_starts_with($rawUrl, '#')) {
                        throw ValidationException::withMessages(["items.{$idx}.url" => 'Internal navigation link must be a clean /path, mailto:, tel:, or #anchor.']);
                    }
                } elseif (! SafeDestination::external($rawUrl)) {
                    throw ValidationException::withMessages(["items.{$idx}.url" => 'External navigation URL must use HTTPS.']);
                }
                $url = $rawUrl;
            }

            $seenClientIds[] = $clientId;
            $normalized[] = [
                'client_id' => $clientId,
                'parent_client_id' => $parentClientId,
                'label' => mb_substr($label, 0, 120),
                'link_type' => $linkType->value,
                'linkable_type' => $linkableType,
                'linkable_id' => $linkableId,
                'url' => $url,
                'icon_key' => isset($raw['icon_key']) && is_string($raw['icon_key']) ? mb_substr(trim($raw['icon_key']), 0, 80) : null,
                'target' => $target->value,
                'sort_order' => (int) ($raw['sort_order'] ?? ($idx + 1)),
                'is_enabled' => array_key_exists('is_enabled', $raw) ? (bool) $raw['is_enabled'] : true,
            ];
        }

        // Reject circular references & depth > 2 cleanly.
        $byId = [];
        foreach ($normalized as $entry) {
            $byId[$entry['client_id']] = $entry;
        }
        foreach ($normalized as $idx => $entry) {
            $pid = $entry['parent_client_id'];
            if ($pid === null) {
                continue;
            }
            if (! isset($byId[$pid])) {
                throw ValidationException::withMessages(["items.{$idx}.parent_client_id" => 'Parent navigation item not found.']);
            }
            if ($byId[$pid]['parent_client_id'] !== null) {
                throw ValidationException::withMessages(["items.{$idx}.parent_client_id" => 'Navigation nesting supports at most two levels.']);
            }
        }

        return $normalized;
    }

    /** @return array{key: string, href: string, route_name: string, available: bool}|null */
    private function resolveTargetHref(MenuLinkType $linkType, ?Model $linkable, ?string $url): ?array
    {
        if ($linkType === MenuLinkType::ExternalUrl) {
            if ($url === null || ! SafeDestination::external($url)) {
                return null;
            }

            return [
                'key' => 'ext-'.substr(md5($url), 0, 8),
                'href' => $url,
                'route_name' => 'external',
                'available' => true,
            ];
        }

        if ($linkType === MenuLinkType::InternalUrl) {
            if ($url === null || $url === '' || str_starts_with($url, '/admin')) {
                return null;
            }

            return [
                'key' => 'url-'.substr(md5($url), 0, 8),
                'href' => $url,
                'route_name' => 'custom_url',
                'available' => true,
            ];
        }

        if ($linkable === null) {
            return null;
        }

        if ($linkable instanceof Page) {
            $path = $this->canonical->pathForEntity($linkable);
            $routeName = match ($linkable->page_type->value) {
                'home' => 'public.home',
                'about' => 'public.about',
                'services' => 'public.services.index',
                'industries' => 'public.industries.index',
                'portfolio' => 'public.portfolio.index',
                'film-promotions' => 'public.film-promotions',
                'contact' => 'public.contact.show',
                'legal' => 'public.'.$linkable->slug,
                default => 'public.pages.show',
            };
            $available = $linkable->page_type->value === 'legal' || $linkable->page_type->value === 'custom'
                ? ($linkable->status === PublicationStatus::Published && Route::has($routeName))
                : Route::has($routeName);

            return [
                'key' => $linkable->slug,
                'href' => $path,
                'route_name' => $routeName,
                'available' => $available,
            ];
        }

        if ($linkable instanceof Service) {
            if ($linkable->status !== PublicationStatus::Published) {
                return null;
            }
            $isFilm = $linkable->destination_type === ServiceDestination::DedicatedPage;
            $routeName = $isFilm ? 'public.film-promotions' : 'public.services.show';

            return [
                'key' => $linkable->slug,
                'href' => $this->canonical->pathForEntity($linkable),
                'route_name' => $routeName,
                'available' => Route::has($routeName),
            ];
        }

        if ($linkable instanceof Industry) {
            if ($linkable->status !== PublicationStatus::Published) {
                return null;
            }

            return [
                'key' => $linkable->slug,
                'href' => '/industries/'.$linkable->slug,
                'route_name' => 'public.industries.show',
                'available' => Route::has('public.industries.show'),
            ];
        }

        if ($linkable instanceof PortfolioProject) {
            if ($linkable->status !== PublicationStatus::Published || $linkable->is_demo || $linkable->confidentiality_level->value !== 'public') {
                return null;
            }

            return [
                'key' => $linkable->slug,
                'href' => '/portfolio/'.$linkable->slug,
                'route_name' => 'public.portfolio.show',
                'available' => Route::has('public.portfolio.show'),
            ];
        }

        return null;
    }
}
