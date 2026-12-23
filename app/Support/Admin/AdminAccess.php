<?php

namespace App\Support\Admin;

use App\Enums\AdminStatus;
use App\Enums\AuditEvent;
use App\Models\Admin;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdminAccess
{
    /** @param list<int> $roleIds */
    public function change(Admin $actor, Admin $target, AdminStatus $status, array $roleIds): void
    {
        DB::transaction(function () use ($actor, $target, $status, $roleIds): void {
            $super = Role::query()->where('slug', 'super-admin')->lockForUpdate()->firstOrFail();
            $actor = Admin::query()->lockForUpdate()->whereKey($actor->getKey())->firstOrFail();
            $target = Admin::query()->lockForUpdate()->whereKey($target->getKey())->firstOrFail();

            abort_unless(! $actor->is($target) && $actor->hasRole('super-admin')
                && $actor->securityEligible() && $actor->hasAllPermissions(['roles.assign', 'administrators.update']), 403);

            $roles = Role::query()->whereKey($roleIds)->pluck('id')->all();
            if (count($roles) !== count(array_unique($roleIds))) {
                throw ValidationException::withMessages(['roles' => 'Select existing roles.']);
            }

            $delegated = Permission::query()->whereHas('roles', fn ($role) => $role->whereKey($roleIds))
                ->get(['key'])->map(fn (Permission $permission): string => $permission->key)->all();
            abort_unless($delegated === [] || $actor->hasAllPermissions(array_values($delegated)), 403);

            if ($target->isEligible() && $target->hasRole('super-admin')
                && ($status !== AdminStatus::Active || ! in_array($super->getKey(), $roles, true))
                && ! $super->admins()->active()->whereKeyNot($target->getKey())->exists()) {
                throw ValidationException::withMessages(['status' => 'Keep at least one active Super Administrator.']);
            }

            $target->roles()->sync($roles);
            $target->update(['status' => $status]);
            Audit::record(AuditEvent::RoleAssigned, $actor, $target);
        }, 3);
    }
}
