import { Link, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { Paginated } from '@/types/admin';

type TestimonialRow = {
    id: number;
    author_name: string;
    author_designation: string | null;
    organization_name: string | null;
    client_name: string | null;
    approval_status: string;
    status: string;
};

export default function TestimonialsIndex({
    testimonials,
    clients,
    projects,
    filters,
}: {
    testimonials: Paginated<TestimonialRow>;
    clients: Array<{ id: number; name: string }>;
    projects: Array<{ id: number; title: string }>;
    filters: { search: string; approval_status: string };
}) {
    const [showCreate, setShowCreate] = useState(false);

    const form = useForm({
        client_id: '',
        portfolio_project_id: '',
        author_name: '',
        author_designation: '',
        organization_name: '',
        testimonial: '',
        rating: '5',
    });

    return (
        <AdminShell
            title="Testimonials"
            subtitle="Manage verified client testimonials. Editing testimonial text resets consent approval until re-verified."
            breadcrumbs={[{ label: 'Testimonials' }]}
            actions={
                <Can permission="testimonials.create">
                    <Button
                        type="button"
                        size="sm"
                        onClick={() => setShowCreate((v) => !v)}
                    >
                        <Plus size={14} aria-hidden />
                        {showCreate ? 'Close' : 'New Testimonial'}
                    </Button>
                </Can>
            }
        >
            <div className="space-y-5">
                {showCreate ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/admin/testimonials', {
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
                                label="Author Name"
                                required
                                value={form.data.author_name}
                                error={form.errors.author_name}
                                onChange={(e) =>
                                    form.setData('author_name', e.target.value)
                                }
                            />
                            <Field
                                label="Designation"
                                value={form.data.author_designation}
                                onChange={(e) =>
                                    form.setData(
                                        'author_designation',
                                        e.target.value,
                                    )
                                }
                            />
                            <Field
                                label="Organization"
                                value={form.data.organization_name}
                                onChange={(e) =>
                                    form.setData(
                                        'organization_name',
                                        e.target.value,
                                    )
                                }
                            />
                            <div className="grid gap-2">
                                <Label>Client (optional)</Label>
                                <select
                                    value={form.data.client_id}
                                    onChange={(e) =>
                                        form.setData(
                                            'client_id',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="">None</option>
                                    {clients.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Portfolio Project (optional)</Label>
                                <select
                                    value={form.data.portfolio_project_id}
                                    onChange={(e) =>
                                        form.setData(
                                            'portfolio_project_id',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="">None</option>
                                    {projects.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.title}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="new-test-quote">
                                Genuine Testimonial Quote
                            </Label>
                            <textarea
                                id="new-test-quote"
                                rows={3}
                                required
                                value={form.data.testimonial}
                                onChange={(e) =>
                                    form.setData('testimonial', e.target.value)
                                }
                                className="w-full rounded-md border border-input bg-background p-3 text-sm"
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setShowCreate(false)}
                            >
                                Cancel
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                Save Draft Testimonial
                            </Button>
                        </div>
                    </form>
                ) : null}

                <div className="flex flex-wrap gap-2">
                    {['', 'pending', 'approved', 'rejected'].map((st) => (
                        <Button
                            key={st || 'all'}
                            type="button"
                            size="sm"
                            variant={
                                filters.approval_status === st
                                    ? 'default'
                                    : 'outline'
                            }
                            onClick={() =>
                                router.get(
                                    '/admin/testimonials',
                                    { approval_status: st },
                                    { preserveState: true, replace: true },
                                )
                            }
                        >
                            {st || 'All'}
                        </Button>
                    ))}
                </div>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[700px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Author</th>
                                <th className="px-4 py-3">Consent Approval</th>
                                <th className="px-4 py-3">Publication</th>
                                <th className="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {testimonials.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        No testimonials recorded yet.
                                    </td>
                                </tr>
                            ) : (
                                testimonials.data.map((t) => (
                                    <tr key={t.id}>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={`/admin/testimonials/${t.id}`}
                                                className="font-semibold text-obsidian hover:underline"
                                            >
                                                {t.author_name}
                                            </Link>
                                            <p className="text-xs text-muted-foreground">
                                                {[
                                                    t.author_designation,
                                                    t.organization_name,
                                                ]
                                                    .filter(Boolean)
                                                    .join(' • ')}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge
                                                value={t.approval_status}
                                            />
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge value={t.status} />
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/testimonials/${t.id}`}
                                                >
                                                    Manage
                                                </Link>
                                            </Button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={testimonials} />
            </div>
        </AdminShell>
    );
}
