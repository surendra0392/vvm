import { Link, router, useForm } from '@inertiajs/react';
import { KeyRound, Plus, Shield } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import ConfirmAction from '@/components/admin/confirm-action';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginated } from '@/types/admin';

type RoleRow = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    admins_count: number;
    permissions_count: number;
    is_system: boolean;
};

export default function RolesIndex({
    roles,
    filters,
    recentlyConfirmed,
}: {
    roles: Paginated<RoleRow>;
    filters: { search: string };
    recentlyConfirmed: boolean;
}) {
    const [search, setSearch] = useState(filters.search);
    const [showCreate, setShowCreate] = useState(false);

    const createForm = useForm({
        name: '',
        slug: '',
        description: '',
    });

    return (
        <AdminShell
            title="Roles & Permissions"
            subtitle="Inspect the 8 system roles and configure custom permission sets."
            breadcrumbs={[{ label: 'Roles & Permissions' }]}
            actions={
                <Can permission="roles.create">
                    <Button
                        type="button"
                        size="sm"
                        onClick={() => setShowCreate((v) => !v)}
                    >
                        <Plus size={15} aria-hidden />
                        {showCreate ? 'Close Form' : 'Create Role'}
                    </Button>
                </Can>
            }
        >
            <div className="space-y-5">
                {!recentlyConfirmed ? (
                    <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-warning/40 bg-warning/10 p-4 text-sm">
                        <span>
                            Recent password confirmation is required before
                            modifying roles or permission assignments.
                        </span>
                        <Button size="sm" variant="outline" asChild>
                            <Link href="/admin/confirm-password?return=/admin/roles">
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
                            createForm.post('/admin/roles', {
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
                            Create Custom Role
                        </h2>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Role Name"
                                required
                                value={createForm.data.name}
                                error={createForm.errors.name}
                                onChange={(e) =>
                                    createForm.setData('name', e.target.value)
                                }
                            />
                            <Field
                                label="Slug (optional)"
                                value={createForm.data.slug}
                                error={createForm.errors.slug}
                                onChange={(e) =>
                                    createForm.setData('slug', e.target.value)
                                }
                                placeholder="e.g. junior-editor"
                            />
                        </div>
                        <Field
                            label="Description"
                            value={createForm.data.description}
                            onChange={(e) =>
                                createForm.setData(
                                    'description',
                                    e.target.value,
                                )
                            }
                        />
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
                                Create Role
                            </Button>
                        </div>
                    </form>
                ) : null}

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get(
                            '/admin/roles',
                            { search },
                            { preserveState: true, replace: true },
                        );
                    }}
                    className="flex items-center gap-3 rounded-xl border border-border bg-card p-4"
                >
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search roles..."
                        className="max-w-sm bg-background"
                    />
                    <Button type="submit" size="sm">
                        Search
                    </Button>
                </form>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[680px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Role</th>
                                <th className="px-4 py-3">Type</th>
                                <th className="px-4 py-3">Administrators</th>
                                <th className="px-4 py-3">Permissions</th>
                                <th className="px-4 py-3 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {roles.data.map((role) => (
                                <tr
                                    key={role.id}
                                    className="hover:bg-background/60"
                                >
                                    <td className="px-4 py-3">
                                        <Link
                                            href={`/admin/roles/${role.id}`}
                                            className="font-semibold text-obsidian hover:underline"
                                        >
                                            {role.name}
                                        </Link>
                                        <p className="text-xs text-muted-foreground">
                                            <code>{role.slug}</code>
                                            {role.description
                                                ? ` — ${role.description}`
                                                : ''}
                                        </p>
                                    </td>
                                    <td className="px-4 py-3 text-xs">
                                        {role.is_system ? (
                                            <span className="inline-flex items-center gap-1 rounded bg-secondary px-2 py-0.5 font-medium text-obsidian">
                                                <Shield size={12} aria-hidden />
                                                System Role
                                            </span>
                                        ) : (
                                            <span className="rounded bg-muted px-2 py-0.5 text-muted-foreground">
                                                Custom
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 text-xs">
                                        {role.admins_count}
                                    </td>
                                    <td className="px-4 py-3 text-xs">
                                        {role.permissions_count}
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex justify-end gap-2">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/roles/${role.id}`}
                                                >
                                                    Permission Matrix
                                                </Link>
                                            </Button>
                                            {!role.is_system ? (
                                                <Can permission="roles.delete">
                                                    <ConfirmAction
                                                        label="Delete"
                                                        message={`Delete custom role "${role.name}"? Roles with assigned administrators cannot be deleted.`}
                                                        onConfirm={() =>
                                                            router.delete(
                                                                `/admin/roles/${role.id}`,
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    />
                                                </Can>
                                            ) : null}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>

                <Pagination data={roles} />
            </div>
        </AdminShell>
    );
}
