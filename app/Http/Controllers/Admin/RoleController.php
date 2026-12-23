<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Http\Middleware\AdminPasswordConfirmed;
use App\Models\Admin;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Admin\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RoleController
{
    /** @var list<string> */
    public const array SYSTEM_ROLE_SLUGS = [
        'super-admin',
        'administrator',
        'content-manager',
        'creative-manager',
        'film-campaign-manager',
        'lead-manager',
        'seo-manager',
        'viewer',
    ];

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $roles = Role::query()
            ->withCount(['admins', 'permissions'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('slug', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'admins_count' => (int) ($role->getAttribute('admins_count') ?? 0),
                'permissions_count' => (int) ($role->getAttribute('permissions_count') ?? 0),
                'is_system' => in_array($role->slug, self::SYSTEM_ROLE_SLUGS, true),
            ]);

        return Inertia::render('admin/roles/index', [
            'roles' => $roles,
            'filters' => ['search' => $search],
            'recentlyConfirmed' => AdminPasswordConfirmed::recent($request),
        ]);
    }

    public function show(Request $request, Role $role): Response
    {
        $role->load(['permissions:id,name,key', 'admins:id,name,email,status']);

        $allPermissions = Permission::query()
            ->orderBy('key')
            ->get(['id', 'name', 'key', 'description'])
            ->groupBy(fn (Permission $p): string => explode('.', $p->key)[0])
            ->map(fn ($group, string $module): array => [
                'module' => $module,
                'label' => Str::headline($module),
                'permissions' => $group->map(fn (Permission $p): array => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'key' => $p->key,
                ])->values()->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('admin/roles/show', [
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'is_system' => in_array($role->slug, self::SYSTEM_ROLE_SLUGS, true),
                'is_super_admin' => $role->slug === 'super-admin',
                'permission_ids' => $role->permissions->pluck('id')->map(fn (mixed $v): int => (int) $v)->values()->all(),
                'admins' => $role->admins->map(fn (Admin $a): array => [
                    'id' => $a->id,
                    'name' => $a->name,
                    'email' => $a->email,
                    'status' => $a->status->value,
                ])->values()->all(),
            ],
            'permissionGroups' => $allPermissions,
            'recentlyConfirmed' => AdminPasswordConfirmed::recent($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user('admin');
        abort_unless($actor instanceof Admin && $actor->hasPermission('roles.create'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9-]+$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'permission_ids' => ['array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $slug = ! empty($data['slug']) ? Str::slug((string) $data['slug']) : Str::slug((string) $data['name']);
        if ($slug === '' || Role::query()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'A role with this slug already exists.']);
        }

        /** @var list<int> $permIds */
        $permIds = array_values(array_unique(array_map('intval', $data['permission_ids'] ?? [])));
        $permKeys = Permission::query()->whereKey($permIds)->pluck('key')->all();
        abort_unless($permKeys === [] || $actor->hasAllPermissions(array_values($permKeys)), 403);

        $role = DB::transaction(function () use ($data, $slug, $permIds, $actor): Role {
            $role = Role::create([
                'name' => trim((string) $data['name']),
                'slug' => $slug,
                'description' => $data['description'] ?? null,
            ]);
            $role->permissions()->sync($permIds);

            Audit::recordModel(
                AuditEvent::RoleCreated,
                'roles',
                $actor,
                $role,
                "Created role {$role->slug}",
                null,
                ['role_id' => $role->id, 'count' => count($permIds)]
            );

            return $role;
        }, 3);

        return to_route('admin.roles.show', $role)->with('admin_status', "Role '{$role->name}' created.");
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $actor = $request->user('admin');
        abort_unless($actor instanceof Admin && $actor->hasAllPermissions(['roles.update', 'permissions.assign']), 403);

        if ($role->slug === 'super-admin') {
            throw ValidationException::withMessages(['role' => 'The Super Administrator system role cannot be restricted or modified.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'permission_ids' => ['array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        /** @var list<int> $permIds */
        $permIds = array_values(array_unique(array_map('intval', $data['permission_ids'] ?? [])));
        $permKeys = Permission::query()->whereKey($permIds)->pluck('key')->all();
        abort_unless($permKeys === [] || $actor->hasAllPermissions(array_values($permKeys)), 403);

        DB::transaction(function () use ($role, $data, $permIds, $actor): void {
            $locked = Role::query()->whereKey($role->getKey())->lockForUpdate()->firstOrFail();
            $locked->update([
                'name' => trim((string) $data['name']),
                'description' => $data['description'] ?? null,
            ]);
            $locked->permissions()->sync($permIds);

            Audit::recordModel(
                AuditEvent::PermissionChanged,
                'roles',
                $actor,
                $locked,
                "Updated permissions for role {$locked->slug}",
                null,
                ['role_id' => $locked->id, 'count' => count($permIds)]
            );
        }, 3);

        return to_route('admin.roles.show', $role)->with('admin_status', 'Role permissions updated.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $actor = $request->user('admin');
        abort_unless($actor instanceof Admin && $actor->hasPermission('roles.delete'), 403);

        if (in_array($role->slug, self::SYSTEM_ROLE_SLUGS, true)) {
            throw ValidationException::withMessages(['role' => 'Protected system roles cannot be deleted.']);
        }

        if ($role->admins()->exists()) {
            throw ValidationException::withMessages(['role' => 'Reassign all administrators before deleting this role.']);
        }

        DB::transaction(function () use ($role, $actor): void {
            $roleId = $role->id;
            $slug = $role->slug;
            $role->permissions()->detach();
            $role->delete();

            Audit::recordModel(
                AuditEvent::RoleDeleted,
                'roles',
                $actor,
                null,
                "Deleted custom role {$slug}",
                ['role_id' => $roleId]
            );
        }, 3);

        return to_route('admin.roles.index')->with('admin_status', 'Custom role deleted.');
    }
}
