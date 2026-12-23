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

type FaqRow = {
    id: number;
    faq_category_id: number | null;
    category_name: string | null;
    question: string;
    answer: string;
    status: string;
    is_featured: boolean;
    sort_order: number;
    lock_version: number;
    has_unpublished_changes: boolean;
};

export default function FaqsIndex({
    faqs,
    categories,
    filters,
}: {
    faqs: Paginated<FaqRow>;
    categories: Array<{ id: number; name: string }>;
    filters: { search: string; status: string; category_id: number | null };
}) {
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [categoryId, setCategoryId] = useState(
        filters.category_id ? String(filters.category_id) : '',
    );
    const [showCreate, setShowCreate] = useState(false);
    const [editing, setEditing] = useState<FaqRow | null>(null);

    const createForm = useForm({
        faq_category_id: '',
        question: '',
        answer: '',
        is_featured: false,
        sort_order: 0,
    });

    const editForm = useForm({
        faq_category_id: '',
        question: '',
        answer: '',
        is_featured: false,
        sort_order: 0,
        lock_version: 1,
    });

    const startEdit = (faq: FaqRow) => {
        setEditing(faq);
        editForm.setData({
            faq_category_id: faq.faq_category_id
                ? String(faq.faq_category_id)
                : '',
            question: faq.question,
            answer: faq.answer,
            is_featured: faq.is_featured,
            sort_order: faq.sort_order,
            lock_version: faq.lock_version,
        });
    };

    return (
        <AdminShell
            title="FAQ Management"
            subtitle="Revision-controlled frequently asked questions assignable to pages, services, and industries."
            breadcrumbs={[{ label: 'FAQs' }]}
            actions={
                <div className="flex flex-wrap gap-2">
                    <Button size="sm" variant="outline" asChild>
                        <Link href="/admin/faq-categories">Categories</Link>
                    </Button>
                    <Can permission="faqs.create">
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => setShowCreate((v) => !v)}
                        >
                            <Plus size={14} aria-hidden />
                            {showCreate ? 'Close Form' : 'New FAQ'}
                        </Button>
                    </Can>
                </div>
            }
        >
            <div className="space-y-5">
                {showCreate ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            createForm.post('/admin/faqs', {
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
                            Create FAQ Draft
                        </h2>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Question"
                                required
                                value={createForm.data.question}
                                error={createForm.errors.question}
                                onChange={(e) =>
                                    createForm.setData(
                                        'question',
                                        e.target.value,
                                    )
                                }
                            />
                            <div className="grid gap-2">
                                <Label htmlFor="new-faq-cat">Category</Label>
                                <select
                                    id="new-faq-cat"
                                    value={createForm.data.faq_category_id}
                                    onChange={(e) =>
                                        createForm.setData(
                                            'faq_category_id',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="">Uncategorized</option>
                                    {categories.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>
                        <RichTextEditor
                            label="Answer"
                            value={createForm.data.answer}
                            error={createForm.errors.answer}
                            allowImages={false}
                            onChange={(html) =>
                                createForm.setData('answer', html)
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
                                Save FAQ Draft
                            </Button>
                        </div>
                    </form>
                ) : null}

                {editing ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            editForm.patch(`/admin/faqs/${editing.id}`, {
                                preserveScroll: true,
                                onSuccess: () => setEditing(null),
                            });
                        }}
                        className="space-y-4 rounded-xl border border-primary/50 bg-card p-5"
                    >
                        <div className="flex items-center justify-between">
                            <h2 className="font-heading text-base font-semibold text-obsidian">
                                Edit FAQ #{editing.id}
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
                                label="Question"
                                required
                                value={editForm.data.question}
                                error={editForm.errors.question}
                                onChange={(e) =>
                                    editForm.setData('question', e.target.value)
                                }
                            />
                            <div className="grid gap-2">
                                <Label>Category</Label>
                                <select
                                    value={editForm.data.faq_category_id}
                                    onChange={(e) =>
                                        editForm.setData(
                                            'faq_category_id',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="">Uncategorized</option>
                                    {categories.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>
                        <RichTextEditor
                            label="Answer"
                            value={editForm.data.answer}
                            error={editForm.errors.answer}
                            allowImages={false}
                            onChange={(html) =>
                                editForm.setData('answer', html)
                            }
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
                            '/admin/faqs',
                            { search, status, category_id: categoryId },
                            { preserveState: true, replace: true },
                        );
                    }}
                    className="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-card p-4"
                >
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search FAQ question..."
                        className="min-w-52 flex-1 bg-background"
                    />
                    <select
                        value={categoryId}
                        onChange={(e) => setCategoryId(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All categories</option>
                        {categories.map((c) => (
                            <option key={c.id} value={c.id}>
                                {c.name}
                            </option>
                        ))}
                    </select>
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
                                <th className="px-4 py-3">Question</th>
                                <th className="px-4 py-3">Category</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3 text-right">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {faqs.data.map((faq) => (
                                <tr
                                    key={faq.id}
                                    className="hover:bg-background/60"
                                >
                                    <td className="px-4 py-3 font-medium text-obsidian">
                                        {faq.question}
                                    </td>
                                    <td className="px-4 py-3 text-xs text-muted-foreground">
                                        {faq.category_name ?? 'Uncategorized'}
                                    </td>
                                    <td className="px-4 py-3">
                                        <StatusBadge value={faq.status} />
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex flex-wrap justify-end gap-1.5">
                                            <Can permission="faqs.update">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        startEdit(faq)
                                                    }
                                                >
                                                    Edit
                                                </Button>
                                            </Can>
                                            <Can permission="content-reviews.submit">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        router.post(
                                                            `/admin/editorial/faq/${faq.id}/submit-review`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    Submit Review
                                                </Button>
                                            </Can>
                                            <Can permission="faqs.publish">
                                                {faq.status !== 'published' ? (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="secondary"
                                                        onClick={() =>
                                                            router.post(
                                                                `/admin/editorial/faq/${faq.id}/publish`,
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
                                                                `/admin/editorial/faq/${faq.id}/unpublish`,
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
                                                    href={`/admin/revisions/faq/${faq.id}`}
                                                >
                                                    <History
                                                        size={13}
                                                        aria-hidden
                                                    />
                                                    Rev
                                                </Link>
                                            </Button>
                                            <Can permission="faqs.delete">
                                                <ConfirmAction
                                                    label="Delete"
                                                    message="Delete this FAQ?"
                                                    onConfirm={() =>
                                                        router.delete(
                                                            `/admin/faqs/${faq.id}`,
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

                <Pagination data={faqs} />
            </div>
        </AdminShell>
    );
}
