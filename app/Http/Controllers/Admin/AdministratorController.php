<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminStatus;
use App\Enums\AuditEvent;
use App\Http\Middleware\AdminPasswordConfirmed;
use App\Models\Admin;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Admin\AdminAccess;
use App\Support\Admin\Audit;
use App\Support\Admin\PasswordRules;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AdministratorController
{
    public function __construct(
        private readonly AdminAccess $access,
    ) {}

    public function index(Request $request): Response
    {
        $actor = $request->user('admin');
        abort_unless($actor instanceof Admin, 401);

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $role = trim((string) $request->query('role', ''));

        $admins = Admin::query()
            ->with(['roles:id,name,slug'])
            ->withCount(['adminSessions as active_sessions_count' => fn (Builder $q) => $q->whereNull('revoked_at')])
            ->when($search !== '', fn (Builder $q) => $q->where(function (Builder $sub) use ($search): void {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('job_title', 'like', "%{$search}%");
            }))
            ->when($status !== '' && AdminStatus::tryFrom($status) !== null, fn (Builder $q) => $q->where('status', $status))
            ->when($role !== '', fn (Builder $q) => $q->whereHas('roles', fn (Builder $r) => $r->where('slug', $role)))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Admin $admin): array => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'job_title' => $admin->job_title,
                'status' => $admin->status->value,
                'has_two_factor' => $admin->hasConfirmedTwoFactor(),
                'requires_two_factor' => $admin->requiresTwoFactor(),
                'active_sessions_count' => (int) ($admin->getAttribute('active_sessions_count') ?? 0),
                'last_login_at' => $admin->last_login_at?->toIso8601String(),
                'created_at' => $admin->created_at?->toIso8601String(),
                'is_self' => $admin->is($actor),
                'roles' => $admin->roles->map(fn (Role $r): array => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'slug' => $r->slug,
                ])->values()->all(),
            ]);

        return Inertia::render('admin/administrators/index', [
            'admins' => $admins,
            'roles' => Role::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'role' => $role,
            ],
            'recentlyConfirmed' => AdminPasswordConfirmed::recent($request),
            'canManageRoles' => $actor->isSuperAdministrator() && $actor->hasAllPermissions(['roles.assign', 'administrators.update']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user('admin');
        abort_unless($actor instanceof Admin && $actor->hasPermission('administrators.create'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'status' => ['sometimes', Rule::enum(AdminStatus::class)],
            'password' => PasswordRules::newPassword(),
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $email = Str::lower(trim((string) $data['email']));
        if (Admin::withTrashed()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'An administrator account with this email already exists.']);
        }

        /** @var list<int> $roleIds */
        $roleIds = array_values(array_unique(array_map('intval', $data['role_ids'])));

        // Prevent privilege escalation beyond actor's own permissions.
        $delegated = Permission::query()
            ->whereHas('roles', fn (Builder $q) => $q->whereKey($roleIds))
            ->pluck('key')
            ->all();
        abort_unless($delegated === [] || $actor->hasAllPermissions(array_values($delegated)), 403);

        if (Role::query()->whereKey($roleIds)->where('slug', 'super-admin')->exists() && ! $actor->isSuperAdministrator()) {
            abort(403, 'Only a Super Administrator may assign the Super Administrator role.');
        }

        DB::transaction(function () use ($data, $email, $roleIds, $actor): void {
            $created = new Admin;
            $created->fill([
                'name' => trim((string) $data['name']),
                'email' => $email,
                'job_title' => $data['job_title'] ?? null,
                'phone' => $data['phone'] ?? null,
                'status' => $data['status'] ?? AdminStatus::Active->value,
                'password' => $data['password'],
            ]);
            $created->forceFill(['password_changed_at' => now()])->save();
            $created->roles()->sync($roleIds);

            Audit::recordModel(
                AuditEvent::AdministratorCreated,
                'administrators',
                $actor,
                $created,
                'Provisioned administrator account',
                null,
                ['status' => $created->status->value]
            );
        }, 3);

        return to_route('admin.administrators.index')->with('admin_status', 'Administrator account created.');
    }

    public function update(Request $request, Admin $administrator): RedirectResponse
    {
        $actor = $request->user('admin');
        abort_unless($actor instanceof Admin && $actor->hasPermission('administrators.update'), 403);

        if ($actor->is($administrator)) {
            throw ValidationException::withMessages(['administrator' => 'Use My Profile or Security Settings to modify your own account.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'status' => ['sometimes', Rule::enum(AdminStatus::class)],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer', 'exists:roles,id'],
        ]);

        $email = Str::lower(trim((string) $data['email']));
        if (Admin::withTrashed()->where('email', $email)->whereKeyNot($administrator->getKey())->exists()) {
            throw ValidationException::withMessages(['email' => 'Another administrator already uses this email address.']);
        }

        /** @var list<int> $roleIds */
        $roleIds = array_values(array_unique(array_map('intval', $data['role_ids'])));
        $targetStatus = AdminStatus::from((string) $data['status']);

        $currentRoles = $administrator->roles()->pluck('roles.id')->map(fn (mixed $v): int => (int) $v)->all();
        sort($currentRoles);
        $sortedTargetRoles = $roleIds;
        sort($sortedTargetRoles);
        $accessChanged = $currentRoles !== $sortedTargetRoles || $administrator->status !== $targetStatus;

        if ($accessChanged) {
            // Mandatory centralized Super Admin + final active Super Admin + anti-escalation boundary.
            $this->access->change($actor, $administrator, $targetStatus, $roleIds);
        }

        DB::transaction(function () use ($administrator, $data, $email, $actor): void {
            /** @var Admin $locked */
            $locked = Admin::query()->whereKey($administrator->getKey())->lockForUpdate()->firstOrFail();
            $locked->update([
                'name' => trim((string) $data['name']),
                'email' => $email,
                'job_title' => $data['job_title'] ?? null,
                'phone' => $data['phone'] ?? null,
            ]);

            Audit::recordModel(
                AuditEvent::AdministratorUpdated,
                'administrators',
                $actor,
                $locked,
                'Updated administrator details'
            );
        }, 3);

        return to_route('admin.administrators.index')->with('admin_status', 'Administrator updated.');
    }

    public function revokeSessions(Request $request, Admin $administrator): RedirectResponse
    {
        $actor = $request->user('admin');
        abort_unless($actor instanceof Admin && $actor->hasPermission('administrators.update'), 403);
        abort_if($actor->is($administrator), 403, 'Revoke your own sessions from Security Settings.');

        if ($administrator->isSuperAdministrator() && ! $actor->isSuperAdministrator()) {
            abort(403, 'Only a Super Administrator may revoke a Super Administrator session.');
        }

        $count = $administrator->adminSessions()->whereNull('revoked_at')->update(['revoked_at' => now()]);

        Audit::recordModel(
            AuditEvent::AdminOtherSessionsRevoked,
            'administrators',
            $actor,
            $administrator,
            "Revoked {$count} active administrator session(s)",
            null,
            ['count' => $count]
        );

        return to_route('admin.administrators.index')->with('admin_status', "Revoked {$count} active session(s) for {$administrator->name}.");
    }

    public function sendPasswordReset(Request $request, Admin $administrator): RedirectResponse
    {
        $actor = $request->user('admin');
        abort_unless($actor instanceof Admin && $actor->hasPermission('administrators.update'), 403);

        if (! $administrator->isEligible()) {
            throw ValidationException::withMessages(['administrator' => 'Only active administrators can receive a password reset link.']);
        }

        try {
            Password::broker('admins')->sendResetLink(['email' => $administrator->email, 'status' => 'active']);
        } catch (TransportExceptionInterface) {
            // Mail transport may be log/unconfigured locally; audit and fail gracefully.
        }

        Audit::recordModel(
            AuditEvent::AdminResetRequested,
            'administrators',
            $actor,
            $administrator,
            'Dispatched administrator password reset link'
        );

        return to_route('admin.administrators.index')->with('admin_status', "Password reset instructions queued for {$administrator->name}.");
    }
}
