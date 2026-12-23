import { Link, router, useForm } from '@inertiajs/react';
import { Download, Plus } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import AdminDate from '@/components/admin/date';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Paginated } from '@/types/admin';

type EnquiryRow = {
    id: number;
    enquiry_reference: string;
    enquiry_type: string;
    full_name: string;
    email: string;
    company_name: string | null;
    service_name: string | null;
    status: string;
    priority: string;
    assigned_admin_name: string | null;
    notes_count: number;
    follow_ups_count: number;
    proposals_count: number;
    created_at: string | null;
};

export default function EnquiriesIndex({
    enquiries,
    filters,
    options,
}: {
    enquiries: Paginated<EnquiryRow>;
    filters: {
        search: string;
        status: string;
        priority: string;
        enquiry_type: string;
        assigned_admin_id: number | null;
    };
    options: {
        statuses: string[];
        priorities: string[];
        types: string[];
        services: Array<{ id: number; name: string }>;
        industries: Array<{ id: number; name: string }>;
        admins: Array<{ id: number; name: string }>;
    };
}) {
    const [search, setSearch] = useState(filters.search);
    const [status, setStatus] = useState(filters.status);
    const [priority, setPriority] = useState(filters.priority);
    const [enquiryType, setEnquiryType] = useState(filters.enquiry_type);
    const [showCreate, setShowCreate] = useState(false);

    const form = useForm({
        enquiry_type: 'general',
        full_name: '',
        email: '',
        phone: '',
        company_name: '',
        subject: '',
        message: '',
        service_id: '',
        industry_id: '',
        priority: 'medium',
        assigned_admin_id: '',
    });

    const exportParams = new URLSearchParams();
    if (status) exportParams.set('status', status);
    if (priority) exportParams.set('priority', priority);
    if (enquiryType) exportParams.set('enquiry_type', enquiryType);

    return (
        <AdminShell
            title="Enquiry Inbox"
            subtitle="Manage incoming and manually recorded business enquiries with full assignment, pipeline, and privacy controls."
            breadcrumbs={[{ label: 'Enquiries' }]}
            actions={
                <div className="flex flex-wrap gap-2">
                    <Can permission="enquiries.export">
                        <Button size="sm" variant="outline" asChild>
                            <a
                                href={`/admin/enquiries/export?${exportParams.toString()}`}
                            >
                                <Download size={14} aria-hidden />
                                Export CSV
                            </a>
                        </Button>
                    </Can>
                    <Can permission="enquiries.update">
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => setShowCreate((v) => !v)}
                        >
                            <Plus size={14} aria-hidden />
                            {showCreate ? 'Close' : 'Manual Enquiry'}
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
                            form.post('/admin/enquiries', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    form.reset();
                                    setShowCreate(false);
                                },
                            });
                        }}
                        className="space-y-4 rounded-xl border border-border bg-card p-5"
                    >
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Log Manual Enquiry
                        </h2>
                        <div className="grid gap-4 md:grid-cols-3">
                            <Field
                                label="Full Name"
                                required
                                value={form.data.full_name}
                                error={form.errors.full_name}
                                onChange={(e) =>
                                    form.setData('full_name', e.target.value)
                                }
                            />
                            <Field
                                label="Email"
                                type="email"
                                required
                                value={form.data.email}
                                error={form.errors.email}
                                onChange={(e) =>
                                    form.setData('email', e.target.value)
                                }
                            />
                            <Field
                                label="Phone"
                                value={form.data.phone}
                                onChange={(e) =>
                                    form.setData('phone', e.target.value)
                                }
                            />
                            <Field
                                label="Company"
                                value={form.data.company_name}
                                onChange={(e) =>
                                    form.setData('company_name', e.target.value)
                                }
                            />
                            <div className="grid gap-2">
                                <Label>Enquiry Type</Label>
                                <select
                                    value={form.data.enquiry_type}
                                    onChange={(e) =>
                                        form.setData(
                                            'enquiry_type',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    {options.types.map((t) => (
                                        <option key={t} value={t}>
                                            {t}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Priority</Label>
                                <select
                                    value={form.data.priority}
                                    onChange={(e) =>
                                        form.setData('priority', e.target.value)
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    {options.priorities.map((p) => (
                                        <option key={p} value={p}>
                                            {p}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Service</Label>
                                <select
                                    value={form.data.service_id}
                                    onChange={(e) =>
                                        form.setData(
                                            'service_id',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="">General</option>
                                    {options.services.map((s) => (
                                        <option key={s.id} value={s.id}>
                                            {s.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-2">
                                <Label>Assign Lead Manager</Label>
                                <select
                                    value={form.data.assigned_admin_id}
                                    onChange={(e) =>
                                        form.setData(
                                            'assigned_admin_id',
                                            e.target.value,
                                        )
                                    }
                                    className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                                >
                                    <option value="">Unassigned</option>
                                    {options.admins.map((a) => (
                                        <option key={a.id} value={a.id}>
                                            {a.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <Field
                                label="Subject"
                                value={form.data.subject}
                                onChange={(e) =>
                                    form.setData('subject', e.target.value)
                                }
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="enq-message">Brief / Message</Label>
                            <textarea
                                id="enq-message"
                                rows={3}
                                required
                                value={form.data.message}
                                onChange={(e) =>
                                    form.setData('message', e.target.value)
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
                                Create Enquiry
                            </Button>
                        </div>
                    </form>
                ) : null}

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        router.get(
                            '/admin/enquiries',
                            {
                                search,
                                status,
                                priority,
                                enquiry_type: enquiryType,
                            },
                            { preserveState: true, replace: true },
                        );
                    }}
                    className="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-card p-4"
                >
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search ref, name, email, company..."
                        className="min-w-52 flex-1 bg-background"
                    />
                    <select
                        value={status}
                        onChange={(e) => setStatus(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All statuses</option>
                        {options.statuses.map((s) => (
                            <option key={s} value={s}>
                                {s}
                            </option>
                        ))}
                    </select>
                    <select
                        value={priority}
                        onChange={(e) => setPriority(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All priorities</option>
                        {options.priorities.map((p) => (
                            <option key={p} value={p}>
                                {p}
                            </option>
                        ))}
                    </select>
                    <select
                        value={enquiryType}
                        onChange={(e) => setEnquiryType(e.target.value)}
                        className="h-9 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        <option value="">All types</option>
                        {options.types.map((t) => (
                            <option key={t} value={t}>
                                {t}
                            </option>
                        ))}
                    </select>
                    <Button type="submit" size="sm">
                        Filter
                    </Button>
                </form>

                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[820px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Reference / Lead</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">Priority</th>
                                <th className="px-4 py-3">Assigned</th>
                                <th className="px-4 py-3">Activity</th>
                                <th className="px-4 py-3">Received</th>
                                <th className="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {enquiries.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={7}
                                        className="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        No enquiries found.
                                    </td>
                                </tr>
                            ) : (
                                enquiries.data.map((e) => (
                                    <tr key={e.id}>
                                        <td className="px-4 py-3">
                                            <Link
                                                href={`/admin/enquiries/${e.id}`}
                                                className="font-semibold text-obsidian hover:underline"
                                            >
                                                {e.enquiry_reference} —{' '}
                                                {e.full_name}
                                            </Link>
                                            <p className="text-xs text-muted-foreground">
                                                {e.email}
                                                {e.company_name
                                                    ? ` • ${e.company_name}`
                                                    : ''}
                                            </p>
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge value={e.status} />
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge value={e.priority} />
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {e.assigned_admin_name ??
                                                'Unassigned'}
                                        </td>
                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                            {e.notes_count} notes •{' '}
                                            {e.follow_ups_count} FU •{' '}
                                            {e.proposals_count} prop
                                        </td>
                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                            <AdminDate value={e.created_at} />
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/admin/enquiries/${e.id}`}
                                                >
                                                    Open
                                                </Link>
                                            </Button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={enquiries} />
            </div>
        </AdminShell>
    );
}
