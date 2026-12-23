import { router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import ConfirmAction from '@/components/admin/confirm-action';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/admin';

type CategoryRow = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    is_active: boolean;
    sort_order: number;
    faqs_count: number;
};

export default function FaqCategoriesIndex({
    categories,
}: {
    categories: Paginated<CategoryRow>;
}) {
    const [showCreate, setShowCreate] = useState(false);
    const [editing, setEditing] = useState<CategoryRow | null>(null);

    const createForm = useForm({
        name: '',
        slug: '',
        description: '',
        is_active: true,
        sort_order: 0,
    });

    const editForm = useForm({
        name: '',
        description: '',
        is_active: true,
        sort_order: 0,
    });

    return (
        <AdminShell
            title="FAQ Categories"
            subtitle="Organize frequently asked questions across agency services and campaigns."
            breadcrumbs={[
                { label: 'FAQs', href: '/admin/faqs' },
                { label: 'Categories' },
            ]}
            actions={
                <Can permission="faqs.create">
                    <Button
                        type="button"
                        size="sm"
                        onClick={() => setShowCreate((v) => !v)}
                    >
                        <Plus size={14} aria-hidden />
                        {showCreate ? 'Close' : 'New Category'}
                    </Button>
                </Can>
            }
        >
            <div className="space-y-5">
                {showCreate ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            createForm.post('/admin/faq-categories', {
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
                                label="Category Name"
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
                                Create Category
                            </Button>
                        </div>
                    </form>
                ) : null}

                {editing ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            editForm.patch(
                                `/admin/faq-categories/${editing.id}`,
                                {
                                    preserveScroll: true,
                                    onSuccess: () => setEditing(null),
                                },
                            );
                        }}
                        className="space-y-4 rounded-xl border border-primary/50 bg-card p-5"
                    >
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Category Name"
                                required
                                value={editForm.data.name}
                                onChange={(e) =>
                                    editForm.setData('name', e.target.value)
                                }
                            />
                            <Field
                                label="Sort Order"
                                type="number"
                                value={String(editForm.data.sort_order)}
                                onChange={(e) =>
                                    editForm.setData(
                                        'sort_order',
                                        Number(e.target.value),
                                    )
                                }
                            />
                        </div>
                        <Field
                            label="Description"
                            value={editForm.data.description}
                            onChange={(e) =>
                                editForm.setData('description', e.target.value)
                            }
                        />
                        <label className="inline-flex items-center gap-2 text-xs">
                            <input
                                type="checkbox"
                                checked={editForm.data.is_active}
                                onChange={(e) =>
                                    editForm.setData(
                                        'is_active',
                                        e.target.checked,
                                    )
                                }
                            />
                            Active category
                        </label>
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
                                Save Category
                            </Button>
                        </div>
                    </form>
                ) : null}

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[640px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Category</th>
                                <th className="px-4 py-3">FAQs</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {categories.data.map((cat) => (
                                <tr
                                    key={cat.id}
                                    className="hover:bg-background/60"
                                >
                                    <td className="px-4 py-3">
                                        <p className="font-semibold text-obsidian">
                                            {cat.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            <code>{cat.slug}</code>
                                        </p>
                                    </td>
                                    <td className="px-4 py-3 text-xs">
                                        {cat.faqs_count}
                                    </td>
                                    <td className="px-4 py-3">
                                        <StatusBadge
                                            value={
                                                cat.is_active
                                                    ? 'active'
                                                    : 'inactive'
                                            }
                                        />
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex justify-end gap-2">
                                            <Can permission="faqs.update">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => {
                                                        setEditing(cat);
                                                        editForm.setData({
                                                            name: cat.name,
                                                            description:
                                                                cat.description ??
                                                                '',
                                                            is_active:
                                                                cat.is_active,
                                                            sort_order:
                                                                cat.sort_order,
                                                        });
                                                    }}
                                                >
                                                    Edit
                                                </Button>
                                            </Can>
                                            <Can permission="faqs.delete">
                                                <ConfirmAction
                                                    label="Delete"
                                                    message={`Delete category "${cat.name}"?`}
                                                    onConfirm={() =>
                                                        router.delete(
                                                            `/admin/faq-categories/${cat.id}`,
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

                <Pagination data={categories} />
            </div>
        </AdminShell>
    );
}
