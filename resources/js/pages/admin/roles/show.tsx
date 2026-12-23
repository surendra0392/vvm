import { Link, useForm } from '@inertiajs/react';
import { KeyRound } from 'lucide-react';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';

type PermissionGroup = {
    module: string;
    label: string;
    permissions: Array<{ id: number; name: string; key: string }>;
};

type RoleDetail = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    is_system: boolean;
    is_super_admin: boolean;
    permission_ids: number[];
    admins: Array<{ id: number; name: string; email: string; status: string }>;
};

export default function RoleShow({
    role,
    permissionGroups,
    recentlyConfirmed,
}: {
    role: RoleDetail;
    permissionGroups: PermissionGroup[];
    recentlyConfirmed: boolean;
}) {
    const perms = useAdminPermissions();
    const canEdit =
        perms.has('roles.update') &&
        perms.has('permissions.assign') &&
        !role.is_super_admin;

    const form = useForm({
        name: role.name,
        description: role.description ?? '',
        permission_ids: role.permission_ids,
    });

    const togglePermission = (id: number) => {
        if (!canEdit) return;
        const set = new Set(form.data.permission_ids);
        if (set.has(id)) set.delete(id);
        else set.add(id);
        form.setData('permission_ids', Array.from(set));
    };

    const toggleModule = (group: PermissionGroup) => {
        if (!canEdit) return;
        const ids = group.permissions.map((p) => p.id);
        const set = new Set(form.data.permission_ids);
        const allSelected = ids.every((id) => set.has(id));
        ids.forEach((id) => (allSelected ? set.delete(id) : set.add(id)));
        form.setData('permission_ids', Array.from(set));
    };

    return (
        <AdminShell
            title={role.name}
            subtitle={`Role slug: ${role.slug}${role.is_super_admin ? ' — Protected Super Administrator role retains all permissions.' : ''}`}
            breadcrumbs={[
                { label: 'Roles & Permissions', href: '/admin/roles' },
                { label: role.name },
            ]}
        >
            <div className="space-y-6">
                {!recentlyConfirmed && canEdit ? (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-warning/40 bg-warning/10 p-4 text-sm">
                        <span>
                            Confirm your password before saving permission
                            changes for this role.
                        </span>
                        <Button size="sm" variant="outline" asChild>
                            <Link
                                href={`/admin/confirm-password?return=/admin/roles/${role.id}`}
                            >
                                <KeyRound size={14} aria-hidden />
                                Confirm Password
                            </Link>
                        </Button>
                    </div>
                ) : null}

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.patch(`/admin/roles/${role.id}`, {
                            preserveScroll: true,
                        });
                    }}
                    className="space-y-6"
                >
                    <div className="grid gap-4 rounded-xl border border-border bg-card p-5 md:grid-cols-2">
                        <Field
                            label="Role Name"
                            value={form.data.name}
                            disabled={!canEdit || role.is_system}
                            error={form.errors.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                        <Field
                            label="Description"
                            value={form.data.description}
                            disabled={!canEdit}
                            error={form.errors.description}
                            onChange={(e) =>
                                form.setData('description', e.target.value)
                            }
                        />
                    </div>

                    <div className="space-y-4">
                        <div className="flex items-center justify-between">
                            <h2 className="font-heading text-base font-semibold text-obsidian">
                                Permission Matrix (
                                {form.data.permission_ids.length} assigned)
                            </h2>
                            {canEdit ? (
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    Save Role & Permissions
                                </Button>
                            ) : null}
                        </div>

                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            {permissionGroups.map((group) => {
                                const selectedCount = group.permissions.filter(
                                    (p) =>
                                        form.data.permission_ids.includes(p.id),
                                ).length;
                                return (
                                    <div
                                        key={group.module}
                                        className="rounded-xl border border-border bg-card p-4"
                                    >
                                        <div className="mb-3 flex items-center justify-between border-b border-border pb-2">
                                            <h3 className="text-sm font-semibold text-obsidian">
                                                {group.label}
                                            </h3>
                                            {canEdit ? (
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        toggleModule(group)
                                                    }
                                                    className="text-xs font-medium text-[#71511d] hover:underline"
                                                >
                                                    {selectedCount ===
                                                    group.permissions.length
                                                        ? 'Clear'
                                                        : 'Select all'}
                                                </button>
                                            ) : (
                                                <span className="text-xs text-muted-foreground">
                                                    {selectedCount}/
                                                    {group.permissions.length}
                                                </span>
                                            )}
                                        </div>
                                        <div className="space-y-2">
                                            {group.permissions.map((perm) => (
                                                <label
                                                    key={perm.id}
                                                    className="flex items-start gap-2 text-xs"
                                                >
                                                    <input
                                                        type="checkbox"
                                                        disabled={!canEdit}
                                                        checked={form.data.permission_ids.includes(
                                                            perm.id,
                                                        )}
                                                        onChange={() =>
                                                            togglePermission(
                                                                perm.id,
                                                            )
                                                        }
                                                        className="mt-0.5"
                                                    />
                                                    <span>
                                                        <span className="block font-medium text-obsidian">
                                                            {perm.name}
                                                        </span>
                                                        <code className="text-[11px] text-muted-foreground">
                                                            {perm.key}
                                                        </code>
                                                    </span>
                                                </label>
                                            ))}
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                </form>

                <section className="rounded-xl border border-border bg-card p-5">
                    <h2 className="mb-3 font-heading text-base font-semibold text-obsidian">
                        Assigned Administrators ({role.admins.length})
                    </h2>
                    {role.admins.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No administrators currently assigned to this role.
                        </p>
                    ) : (
                        <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                            {role.admins.map((a) => (
                                <div
                                    key={a.id}
                                    className="flex items-center justify-between rounded-lg border border-border bg-background px-3 py-2 text-xs"
                                >
                                    <div>
                                        <p className="font-semibold text-obsidian">
                                            {a.name}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {a.email}
                                        </p>
                                    </div>
                                    <StatusBadge value={a.status} />
                                </div>
                            ))}
                        </div>
                    )}
                </section>
            </div>
        </AdminShell>
    );
}
