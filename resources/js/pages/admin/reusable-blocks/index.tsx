import { Link, router, useForm } from '@inertiajs/react';
import { History, Plus } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import ConfirmAction from '@/components/admin/confirm-action';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import RichTextEditor from '@/components/admin/rich-text-editor';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Paginated } from '@/types/admin';

type BlockRow = {
    id: number;
    name: string;
    block_key: string;
    block_type: string;
    heading: string | null;
    body: string | null;
    status: string;
    lock_version: number;
    has_unpublished_changes: boolean;
    sections_count: number;
};

export default function ReusableBlocksIndex({
    blocks,
    blockTypes,
    filters,
}: {
    blocks: Paginated<BlockRow>;
    blockTypes: string[];
    filters: { search: string; status: string };
}) {
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [showCreate, setShowCreate] = useState(false);
    const [editing, setEditing] = useState<BlockRow | null>(null);

    const createForm = useForm({
        name: '',
        block_key: '',
        block_type: blockTypes[0] ?? 'cta',
        heading: '',
        body: '',
    });

    const editForm = useForm({
        name: '',
        block_type: blockTypes[0] ?? 'cta',
        heading: '',
        body: '',
        lock_version: 1,
    });

    return (
        <AdminShell
            title="Reusable Content Blocks"
            subtitle="Shared published content blocks with independent revision isolation across website pages."
            breadcrumbs={[{ label: 'Reusable Blocks' }]}
            actions={
                <Can permission="reusable-blocks.create">
                    <Button
                        type="button"
                        size="sm"
                        onClick={() => setShowCreate((v) => !v)}
                    >
                        <Plus size={14} aria-hidden />
                        {showCreate ? 'Close' : 'New Block'}
                    </Button>
                </Can>
            }
        >
            <div className="space-y-5">
                {showCreate ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            createForm.post('/admin/reusable-blocks', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    createForm.reset();
                                    setShowCreate(false);
                                },
                            });
                        }}
                        className="space-y-4 rounded-xl border border-border bg-card p-5"
                    >
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Block Name"
                                required
                                value={createForm.data.name}
                                error={createForm.errors.name}
                                onChange={(e) =>
                                    createForm.setData('name', e.target.value)
                                }
                            />
                            <Field
                                label="Block Key (optional)"
                                value={createForm.data.block_key}
                                error={createForm.errors.block_key}
                                onChange={(e) =>
                                    createForm.setData(
                                        'block_key',
                                        e.target.value,
                                    )
                                }
                            />
                            <div className="grid gap-2">
                                <Label>Block Type</Label>
                                <select
                                    value={createForm.data.block_type}
                                    onChange={(e) =>
                                        createForm.setData(
                                            'block_type',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    {blockTypes.map((t) => (
                                        <option key={t} value={t}>
                                            {t}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Field
                                label="Heading"
                                value={createForm.data.heading}
                                onChange={(e) =>
                                    createForm.setData(
                                        'heading',
                                        e.target.value,
                                    )
                                }
                            />
                        </div>
                        <RichTextEditor
                            label="Block Rich Content"
                            value={createForm.data.body}
                            onChange={(html) =>
                                createForm.setData('body', html)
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
                                Create Block Draft
                            </Button>
                        </div>
                    </form>
                ) : null}

                {editing ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            editForm.patch(
                                `/admin/reusable-blocks/${editing.id}`,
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
                                Edit Block: {editing.name}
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
                        <div className="grid gap-4 md:grid-cols-3">
                            <Field
                                label="Name"
                                required
                                value={editForm.data.name}
                                onChange={(e) =>
                                    editForm.setData('name', e.target.value)
                                }
                            />
                            <div className="grid gap-2">
                                <Label>Block Type</Label>
                                <select
                                    value={editForm.data.block_type}
                                    onChange={(e) =>
                                        editForm.setData(
                                            'block_type',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    {blockTypes.map((t) => (
                                        <option key={t} value={t}>
                                            {t}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Field
                                label="Heading"
                                value={editForm.data.heading}
                                onChange={(e) =>
                                    editForm.setData('heading', e.target.value)
                                }
                            />
                        </div>
                        <RichTextEditor
                            label="Block Rich Content"
                            value={editForm.data.body}
                            onChange={(html) => editForm.setData('body', html)}
                        />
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
                                Save Working Draft
                            </Button>
                        </div>
                    </form>
                ) : null}

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get(
                            '/admin/reusable-blocks',
                            { search, status },
                            { preserveState: true, replace: true },
                        );
                    }}
                    className="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-card p-4"
                >
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search block name or key..."
                        className="min-w-52 flex-1 bg-background"
                    />
                    <select
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All statuses</option>
                        <option value="draft">Draft</option>
                        <option value="published">Published</option>
                        <option value="archived">Archived</option>
                    </select>
                    <Button type="submit" size="sm">
                        Filter
                    </Button>
                </form>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[740px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Block</th>
                                <th className="px-4 py-3">Type</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">Usage</th>
                                <th className="px-4 py-3 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {blocks.data.map((b) => (
                                <tr
                                    key={b.id}
                                    className="hover:bg-background/60"
                                >
                                    <td className="px-4 py-3">
                                        <p className="font-semibold text-obsidian">
                                            {b.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            <code>{b.block_key}</code>
                                        </p>
                                    </td>
                                    <td className="px-4 py-3 text-xs">
                                        {b.block_type}
                                    </td>
                                    <td className="px-4 py-3">
                                        <StatusBadge value={b.status} />
                                    </td>
                                    <td className="px-4 py-3 text-xs text-muted-foreground">
                                        {b.sections_count} section(s)
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex flex-wrap justify-end gap-1.5">
                                            <Can permission="reusable-blocks.update">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => {
                                                        setEditing(b);
                                                        editForm.setData({
                                                            name: b.name,
                                                            block_type:
                                                                b.block_type,
                                                            heading:
                                                                b.heading ?? '',
                                                            body: b.body ?? '',
                                                            lock_version:
                                                                b.lock_version,
                                                        });
                                                    }}
                                                >
                                                    Edit
                                                </Button>
                                            </Can>
                                            <Can permission="reusable-blocks.publish">
                                                {b.status !== 'published' ? (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="secondary"
                                                        onClick={() =>
                                                            router.post(
                                                                `/admin/editorial/reusable-block/${b.id}/publish`,
                                                                {
                                                                    direct_publish: true,
                                                                },
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Publish
                                                    </Button>
                                                ) : (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            router.post(
                                                                `/admin/editorial/reusable-block/${b.id}/unpublish`,
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Unpublish
                                                    </Button>
                                                )}
                                            </Can>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/revisions/reusable-block/${b.id}`}
                                                >
                                                    <History
                                                        size={13}
                                                        aria-hidden
                                                    />
                                                    Rev
                                                </Link>
                                            </Button>
                                            <Can permission="reusable-blocks.delete">
                                                <ConfirmAction
                                                    label="Delete"
                                                    message={`Delete reusable block "${b.name}"?`}
                                                    onConfirm={() =>
                                                        router.delete(
                                                            `/admin/reusable-blocks/${b.id}`,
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

                <Pagination data={blocks} />
            </div>
        </AdminShell>
    );
}
