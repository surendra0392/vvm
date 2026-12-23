import { Link, router, useForm } from '@inertiajs/react';
import { KeyRound, Plus, ShieldAlert, UserCog } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import ConfirmAction from '@/components/admin/confirm-action';
import AdminDate from '@/components/admin/date';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Paginated } from '@/types/admin';

type RoleOption = { id: number; name: string; slug: string };
type AdminRow = {
    id: number;
    name: string;
    email: string;
    job_title: string | null;
    status: string;
    has_two_factor: boolean;
    requires_two_factor: boolean;
    active_sessions_count: number;
    last_login_at: string | null;
    is_self: boolean;
    roles: RoleOption[];
};

export default function AdministratorsIndex({
    admins,
    roles,
    filters,
    recentlyConfirmed,
    canManageRoles,
}: {
    admins: Paginated<AdminRow>;
    roles: RoleOption[];
    filters: { search: string; status: string; role: string };
    recentlyConfirmed: boolean;
    canManageRoles: boolean;
}) {
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [roleFilter, setRoleFilter] = useState(filters.role);
    const [showCreate, setShowCreate] = useState(false);
    const [editing, setEditing] = useState<AdminRow | null>(null);

    const createForm = useForm({
        name: '',
        email: '',
        job_title: '',
        phone: '',
        password: '',
        password_confirmation: '',
        role_ids: [] as number[],
    });

    const editForm = useForm({
        name: '',
        email: '',
        job_title: '',
        status: 'active',
        role_ids: [] as number[],
    });

    const applyFilters = (e: React.FormEvent) => {
        e.preventDefault();
        router.get(
            '/admin/administrators',
            { search, status, role: roleFilter },
            { preserveState: true, replace: true },
        );
    };

    const openEdit = (row: AdminRow) => {
        setEditing(row);
        editForm.setData({
            name: row.name,
            email: row.email,
            job_title: row.job_title ?? '',
            status: row.status,
            role_ids: row.roles.map((r) => r.id),
        });
    };

    const toggleRoleId = (
        current: number[],
        id: number,
        setter: (next: number[]) => void,
    ) => {
        setter(
            current.includes(id)
                ? current.filter((x) => x !== id)
                : [...current, id],
        );
    };

    return (
        <AdminShell
            title="Administrators"
            subtitle="Provision, update, suspend, and manage session lifecycles for Visual Vibe Media administrator accounts."
            breadcrumbs={[{ label: 'Administrators' }]}
            actions={
                <Can permission="administrators.create">
                    <Button
                        type="button"
                        size="sm"
                        onClick={() => setShowCreate((v) => !v)}
                    >
                        <Plus size={15} aria-hidden />
                        {showCreate ? 'Close Form' : 'New Administrator'}
                    </Button>
                </Can>
            }
        >
            <div className="space-y-5">
                {!recentlyConfirmed ? (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-warning/40 bg-warning/10 p-4 text-sm">
                        <div className="flex items-center gap-2">
                            <ShieldAlert
                                size={18}
                                aria-hidden
                                className="text-warning"
                            />
                            <span>
                                Confirm your password before creating, updating,
                                suspending, or revoking administrator sessions.
                            </span>
                        </div>
                        <Button size="sm" variant="outline" asChild>
                            <Link href="/admin/confirm-password?return=/admin/administrators">
                                <KeyRound size={14} aria-hidden />
                                Confirm Password
                            </Link>
                        </Button>
                    </div>
                ) : null}

                {showCreate ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            createForm.post('/admin/administrators', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    createForm.reset();
                                    setShowCreate(false);
                                },
                            });
                        }}
                        className="space-y-4 rounded-xl border border-border bg-card p-5"
                    >
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Provision Administrator
                        </h2>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Full Name"
                                required
                                value={createForm.data.name}
                                error={createForm.errors.name}
                                onChange={(e) =>
                                    createForm.setData('name', e.target.value)
                                }
                            />
                            <Field
                                label="Email Address"
                                type="email"
                                required
                                value={createForm.data.email}
                                error={createForm.errors.email}
                                onChange={(e) =>
                                    createForm.setData('email', e.target.value)
                                }
                            />
                            <Field
                                label="Job Title"
                                value={createForm.data.job_title}
                                error={createForm.errors.job_title}
                                onChange={(e) =>
                                    createForm.setData(
                                        'job_title',
                                        e.target.value,
                                    )
                                }
                            />
                            <Field
                                label="Phone"
                                value={createForm.data.phone}
                                error={createForm.errors.phone}
                                onChange={(e) =>
                                    createForm.setData('phone', e.target.value)
                                }
                            />
                            <Field
                                label="Initial Strong Password"
                                type="password"
                                required
                                value={createForm.data.password}
                                error={createForm.errors.password}
                                onChange={(e) =>
                                    createForm.setData(
                                        'password',
                                        e.target.value,
                                    )
                                }
                            />
                            <Field
                                label="Confirm Password"
                                type="password"
                                required
                                value={createForm.data.password_confirmation}
                                onChange={(e) =>
                                    createForm.setData(
                                        'password_confirmation',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                        <fieldset className="space-y-2">
                            <legend className="text-sm font-medium text-foreground">
                                Assign Roles
                            </legend>
                            <div className="flex flex-wrap gap-2">
                                {roles.map((r) => (
                                    <label
                                        key={r.id}
                                        className="inline-flex items-center gap-2 rounded-lg border border-border bg-background px-3 py-1.5 text-xs"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={createForm.data.role_ids.includes(
                                                r.id,
                                            )}
                                            onChange={() =>
                                                toggleRoleId(
                                                    createForm.data.role_ids,
                                                    r.id,
                                                    (next) =>
                                                        createForm.setData(
                                                            'role_ids',
                                                            next,
                                                        ),
                                                )
                                            }
                                        />
                                        <span>{r.name}</span>
                                    </label>
                                ))}
                            </div>
                        </fieldset>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setShowCreate(false)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={createForm.processing}
                            >
                                Create Administrator
                            </Button>
                        </div>
                    </form>
                ) : null}

                {editing ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            editForm.patch(
                                `/admin/administrators/${editing.id}`,
                                {
                                    preserveScroll: true,
                                    onSuccess: () => setEditing(null),
                                },
                            );
                        }}
                        className="space-y-4 rounded-xl border border-primary/50 bg-card p-5"
                    >
                        <div className="flex items-center justify-between">
                            <h2 className="font-heading text-base font-semibold text-obsidian">
                                Edit Administrator: {editing.name}
                            </h2>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => setEditing(null)}
                            >
                                Close
                            </Button>
                        </div>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Full Name"
                                required
                                value={editForm.data.name}
                                error={editForm.errors.name}
                                onChange={(e) =>
                                    editForm.setData('name', e.target.value)
                                }
                            />
                            <Field
                                label="Email"
                                type="email"
                                required
                                value={editForm.data.email}
                                error={editForm.errors.email}
                                onChange={(e) =>
                                    editForm.setData('email', e.target.value)
                                }
                            />
                            <Field
                                label="Job Title"
                                value={editForm.data.job_title}
                                onChange={(e) =>
                                    editForm.setData(
                                        'job_title',
                                        e.target.value,
                                    )
                                }
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="edit-admin-status">
                                    Account Status
                                </Label>
                                <select
                                    id="edit-admin-status"
                                    value={editForm.data.status}
                                    onChange={(e) =>
                                        editForm.setData(
                                            'status',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                    <option value="suspended">Suspended</option>
                                </select>
                            </div>
                        </div>

                        {canManageRoles && !editing.is_self ? (
                            <fieldset className="space-y-2">
                                <legend className="text-sm font-medium text-foreground">
                                    Assigned Roles
                                </legend>
                                <div className="flex flex-wrap gap-2">
                                    {roles.map((r) => (
                                        <label
                                            key={r.id}
                                            className="inline-flex items-center gap-2 rounded-lg border border-border bg-background px-3 py-1.5 text-xs"
                                        >
                                            <input
                                                type="checkbox"
                                                checked={editForm.data.role_ids.includes(
                                                    r.id,
                                                )}
                                                onChange={() =>
                                                    toggleRoleId(
                                                        editForm.data.role_ids,
                                                        r.id,
                                                        (next) =>
                                                            editForm.setData(
                                                                'role_ids',
                                                                next,
                                                            ),
                                                    )
                                                }
                                            />
                                            <span>{r.name}</span>
                                        </label>
                                    ))}
                                </div>
                            </fieldset>
                        ) : null}

                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditing(null)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={editForm.processing}
                            >
                                Save Changes
                            </Button>
                        </div>
                    </form>
                ) : null}

                <form
                    onSubmit={applyFilters}
                    className="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-card p-4"
                >
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search name, email, or title..."
                        className="min-w-52 flex-1 bg-background"
                    />
                    <select
                        aria-label="Filter by status"
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All statuses</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="suspended">Suspended</option>
                    </select>
                    <select
                        aria-label="Filter by role"
                        value={roleFilter}
                        onChange={(e) => setRoleFilter(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All roles</option>
                        {roles.map((r) => (
                            <option key={r.id} value={r.slug}>
                                {r.name}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" size="sm">
                        Filter
                    </Button>
                </form>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[780px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Administrator</th>
                                <th className="px-4 py-3">Roles</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">2FA</th>
                                <th className="px-4 py-3">Sessions</th>
                                <th className="px-4 py-3">Last Login</th>
                                <th className="px-4 py-3 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {admins.data.map((row) => (
                                <tr
                                    key={row.id}
                                    className="hover:bg-background/60"
                                >
                                    <td className="px-4 py-3">
                                        <p className="font-semibold text-obsidian">
                                            {row.name}
                                            {row.is_self ? ' (You)' : ''}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {row.email}
                                            {row.job_title
                                                ? ` • ${row.job_title}`
                                                : ''}
                                        </p>
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex flex-wrap gap-1">
                                            {row.roles.map((r) => (
                                                <span
                                                    key={r.id}
                                                    className="rounded bg-secondary px-2 py-0.5 text-xs font-medium text-obsidian"
                                                >
                                                    {r.name}
                                                </span>
                                            ))}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3">
                                        <StatusBadge value={row.status} />
                                    </td>
                                    <td className="px-4 py-3 text-xs">
                                        {row.has_two_factor ? (
                                            <span className="font-medium text-success">
                                                Enrolled
                                            </span>
                                        ) : row.requires_two_factor ? (
                                            <span className="font-medium text-warning">
                                                Required
                                            </span>
                                        ) : (
                                            <span className="text-muted-foreground">
                                                Optional
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 text-xs">
                                        {row.active_sessions_count}
                                    </td>
                                    <td className="px-4 py-3 text-xs text-muted-foreground">
                                        <AdminDate value={row.last_login_at} />
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex flex-wrap justify-end gap-1.5">
                                            <Can permission="administrators.update">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        openEdit(row)
                                                    }
                                                >
                                                    <UserCog
                                                        size={14}
                                                        aria-hidden
                                                    />
                                                    Edit
                                                </Button>
                                                <ConfirmAction
                                                    label="Revoke Sessions"
                                                    message={`Revoke all active sessions for ${row.name}?`}
                                                    onConfirm={() =>
                                                        router.post(
                                                            `/admin/administrators/${row.id}/revoke-sessions`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                />
                                                <ConfirmAction
                                                    label="Send Reset"
                                                    message={`Send a password reset email to ${row.email}?`}
                                                    onConfirm={() =>
                                                        router.post(
                                                            `/admin/administrators/${row.id}/password-reset`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                />
                                            </Can>
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <Pagination data={admins} />
            </div>
        </AdminShell>
    );
}
