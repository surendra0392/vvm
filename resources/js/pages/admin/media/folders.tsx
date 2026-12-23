import { Link, router, useForm } from '@inertiajs/react';
import { FolderOpen, Plus } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import ConfirmAction from '@/components/admin/confirm-action';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { Button } from '@/components/ui/button';
import type { Paginated } from '@/types/admin';

type FolderRow = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    assets_count: number;
};

export default function MediaFoldersPage({
    folders,
}: {
    folders: Paginated<FolderRow>;
}) {
    const [showCreate, setShowCreate] = useState(false);
    const form = useForm({ name: '', slug: '', description: '' });

    return (
        <AdminShell
            title="Media Folders"
            subtitle="Organize brand photography, campaign stills, client logos, and private CRM documents."
            breadcrumbs={[
                { label: 'Media Library', href: '/admin/media' },
                { label: 'Folders' },
            ]}
            actions={
                <Can permission="media.update">
                    <Button
                        type="button"
                        size="sm"
                        onClick={() => setShowCreate((v) => !v)}
                    >
                        <Plus size={14} aria-hidden />
                        {showCreate ? 'Close' : 'New Folder'}
                    </Button>
                </Can>
            }
        >
            <div className="space-y-5">
                {showCreate ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/admin/media/folders', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    form.reset();
                                    setShowCreate(false);
                                },
                            });
                        }}
                        className="space-y-4 rounded-xl border border-border bg-card p-5"
                    >
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Folder Name"
                                required
                                value={form.data.name}
                                error={form.errors.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                            <Field
                                label="Slug (optional)"
                                value={form.data.slug}
                                error={form.errors.slug}
                                onChange={(e) =>
                                    form.setData('slug', e.target.value)
                                }
                            />
                        </div>
                        <Field
                            label="Description"
                            value={form.data.description}
                            onChange={(e) =>
                                form.setData('description', e.target.value)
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
                            <Button type="submit" disabled={form.processing}>
                                Create Folder
                            </Button>
                        </div>
                    </form>
                ) : null}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {folders.data.map((f) => (
                        <div
                            key={f.id}
                            className="flex flex-col justify-between rounded-xl border border-border bg-card p-4"
                        >
                            <div>
                                <div className="flex items-center justify-between gap-2">
                                    <Link
                                        href={`/admin/media?folder_id=${f.id}`}
                                        className="flex items-center gap-2 font-heading text-sm font-semibold text-obsidian hover:underline"
                                    >
                                        <FolderOpen
                                            size={16}
                                            aria-hidden
                                            className="text-[#71511d]"
                                        />
                                        {f.name}
                                    </Link>
                                    <span className="rounded bg-secondary px-2 py-0.5 text-xs font-medium text-obsidian">
                                        {f.assets_count}
                                    </span>
                                </div>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {f.description || f.slug}
                                </p>
                            </div>
                            <div className="mt-4 flex items-center justify-between border-t border-border pt-3">
                                <Link
                                    href={`/admin/media?folder_id=${f.id}`}
                                    className="text-xs font-medium text-[#71511d] hover:underline"
                                >
                                    View assets
                                </Link>
                                {f.assets_count === 0 ? (
                                    <Can permission="media.delete">
                                        <ConfirmAction
                                            label="Delete"
                                            message={`Delete empty folder "${f.name}"?`}
                                            onConfirm={() =>
                                                router.delete(
                                                    `/admin/media/folders/${f.id}`,
                                                    { preserveScroll: true },
                                                )
                                            }
                                        />
                                    </Can>
                                ) : null}
                            </div>
                        </div>
                    ))}
                </div>

                <Pagination data={folders} />
            </div>
        </AdminShell>
    );
}
