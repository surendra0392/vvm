import { Link, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Paginated } from '@/types/admin';

type ProjectRow = {
    id: number;
    title: string;
    slug: string;
    project_type: string;
    client_name: string | null;
    confidentiality_level: string;
    is_demo: boolean;
    is_featured: boolean;
    status: string;
    has_case_study: boolean;
    metrics_count: number;
    categories: string[];
};

export default function PortfolioIndex({
    projects,
    categories,
    clients,
    filters,
}: {
    projects: Paginated<ProjectRow>;
    categories: Array<{
        id: number;
        name: string;
        slug: string;
        projects_count: number;
    }>;
    clients: Array<{ id: number; name: string }>;
    filters: { search: string; status: string; confidentiality: string };
}) {
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [confidentiality, setConfidentiality] = useState(
        filters.confidentiality,
    );
    const [showProjectForm, setShowProjectForm] = useState(false);
    const [showCatForm, setShowCatForm] = useState(false);

    const projectForm = useForm({
        title: '',
        slug: '',
        client_id: '',
        project_type: 'campaign',
        confidentiality_level: 'confidential',
        short_description: '',
        is_demo: false,
    });

    const catForm = useForm({ name: '', slug: '', description: '' });

    return (
        <AdminShell
            title="Portfolio & Case Studies"
            subtitle="Manage genuine client portfolio projects, confidentiality rules, and categories."
            breadcrumbs={[{ label: 'Portfolio' }]}
            actions={
                <Can permission="portfolio.create">
                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => setShowCatForm((v) => !v)}
                        >
                            <Plus size={14} aria-hidden />
                            New Category
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => setShowProjectForm((v) => !v)}
                        >
                            <Plus size={14} aria-hidden />
                            New Project
                        </Button>
                    </div>
                </Can>
            }
        >
            <div className="space-y-5">
                {showCatForm ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            catForm.post('/admin/portfolio/categories', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    catForm.reset();
                                    setShowCatForm(false);
                                },
                            });
                        }}
                        className="flex flex-wrap items-end gap-3 rounded-xl border border-border bg-card p-4"
                    >
                        <div className="min-w-48 flex-1">
                            <Field
                                label="Category Name"
                                required
                                value={catForm.data.name}
                                error={catForm.errors.name}
                                onChange={(e) =>
                                    catForm.setData('name', e.target.value)
                                }
                            />
                        </div>
                        <div className="min-w-48 flex-1">
                            <Field
                                label="Slug (optional)"
                                value={catForm.data.slug}
                                onChange={(e) =>
                                    catForm.setData('slug', e.target.value)
                                }
                            />
                        </div>
                        <Button type="submit" disabled={catForm.processing}>
                            Add Category
                        </Button>
                    </form>
                ) : null}

                {showProjectForm ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            projectForm.post('/admin/portfolio', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    projectForm.reset();
                                    setShowProjectForm(false);
                                },
                            });
                        }}
                        className="space-y-4 rounded-xl border border-border bg-card p-5"
                    >
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Create Portfolio Project Draft
                        </h2>
                        <div className="grid gap-4 md:grid-cols-2">
                            <Field
                                label="Project Title"
                                required
                                value={projectForm.data.title}
                                error={projectForm.errors.title}
                                onChange={(e) =>
                                    projectForm.setData('title', e.target.value)
                                }
                            />
                            <Field
                                label="Project Type"
                                required
                                value={projectForm.data.project_type}
                                onChange={(e) =>
                                    projectForm.setData(
                                        'project_type',
                                        e.target.value,
                                    )
                                }
                            />
                            <div className="grid gap-2">
                                <Label>Client (optional)</Label>
                                <select
                                    value={projectForm.data.client_id}
                                    onChange={(e) =>
                                        projectForm.setData(
                                            'client_id',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="">No client linked</option>
                                    {clients.map((c) => (
                                        <option key={c.id} value={c.id}>
                                            {c.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Confidentiality Level</Label>
                                <select
                                    value={
                                        projectForm.data.confidentiality_level
                                    }
                                    onChange={(e) =>
                                        projectForm.setData(
                                            'confidentiality_level',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="confidential">
                                        Confidential (Private)
                                    </option>
                                    <option value="internal">
                                        Internal Only
                                    </option>
                                    <option value="public">
                                        Public Eligible
                                    </option>
                                </select>
                            </div>
                        </div>
                        <Field
                            label="Short Description"
                            value={projectForm.data.short_description}
                            onChange={(e) =>
                                projectForm.setData(
                                    'short_description',
                                    e.target.value,
                                )
                            }
                        />
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setShowProjectForm(false)}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                disabled={projectForm.processing}
                            >
                                Create Project Draft
                            </Button>
                        </div>
                    </form>
                ) : null}

                {categories.length > 0 ? (
                    <div className="flex flex-wrap gap-2">
                        {categories.map((cat) => (
                            <span
                                key={cat.id}
                                className="rounded-lg border border-border bg-card px-3 py-1 text-xs font-medium text-obsidian"
                            >
                                {cat.name} ({cat.projects_count})
                            </span>
                        ))}
                    </div>
                ) : null}

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get(
                            '/admin/portfolio',
                            { search, status, confidentiality },
                            { preserveState: true, replace: true },
                        );
                    }}
                    className="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-card p-4"
                >
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search project title..."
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
                    <select
                        value={confidentiality}
                        onChange={(e) => setConfidentiality(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="">All confidentiality</option>
                        <option value="public">Public</option>
                        <option value="internal">Internal</option>
                        <option value="confidential">Confidential</option>
                    </select>
                    <Button type="submit" size="sm">
                        Filter
                    </Button>
                </form>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[780px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Project</th>
                                <th className="px-4 py-3">Client</th>
                                <th className="px-4 py-3">Confidentiality</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">Details</th>
                                <th className="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {projects.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={6}
                                        className="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        No portfolio projects recorded yet.
                                    </td>
                                </tr>
                            ) : (
                                projects.data.map((p) => (
                                    <tr
                                        key={p.id}
                                        className="hover:bg-background/60"
                                    >
                                        <td className="px-4 py-3">
                                            <Link
                                                href={`/admin/portfolio/${p.id}`}
                                                className="font-semibold text-obsidian hover:underline"
                                            >
                                                {p.title}
                                            </Link>
                                            <p className="text-xs text-muted-foreground">
                                                {p.project_type}
                                                {p.is_demo
                                                    ? ' • DEMO (non-public)'
                                                    : ''}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {p.client_name ?? '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge
                                                value={p.confidentiality_level}
                                            />
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge value={p.status} />
                                        </td>
                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                            {p.has_case_study
                                                ? 'Case Study'
                                                : 'No case study'}{' '}
                                            • {p.metrics_count} metrics
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/portfolio/${p.id}`}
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

                <Pagination data={projects} />
            </div>
        </AdminShell>
    );
}
