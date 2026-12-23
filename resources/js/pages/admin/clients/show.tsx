import { router, useForm } from '@inertiajs/react';
import Can from '@/components/admin/can';
import ConfirmAction from '@/components/admin/confirm-action';
import AdminDate from '@/components/admin/date';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { MediaAssignmentPicker } from '@/components/admin/media-picker';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';
import type { MediaAssignmentView } from '@/types/admin';

type ClientDetail = {
    id: number;
    name: string;
    slug: string;
    short_description: string | null;
    industry_id: number | null;
    website_url: string | null;
    location: string | null;
    is_featured: boolean;
    is_public: boolean;
    logo_publication_approved_at: string | null;
    status: string;
    projects: Array<{ id: number; title: string; status: string }>;
    campaigns: Array<{ id: number; title: string; campaign_status: string }>;
    media_assignments: MediaAssignmentView[];
};

export default function ClientShow({
    client,
    industries,
}: {
    client: ClientDetail;
    industries: Array<{ id: number; name: string }>;
}) {
    const canEdit = useAdminPermissions().has('clients.update');
    const isApproved = Boolean(
        client.is_public && client.logo_publication_approved_at,
    );

    const form = useForm({
        name: client.name,
        short_description: client.short_description ?? '',
        industry_id: client.industry_id ? String(client.industry_id) : '',
        website_url: client.website_url ?? '',
        location: client.location ?? '',
        is_featured: client.is_featured,
        status: client.status,
    });

    return (
        <AdminShell
            title={client.name}
            subtitle="Active client status does not grant public logo display permission — explicit approval is required."
            breadcrumbs={[
                { label: 'Clients', href: '/admin/clients' },
                { label: client.name },
            ]}
        >
            <div className="space-y-6">
                <section className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-border bg-card p-5">
                    <div>
                        <p className="text-xs text-muted-foreground">
                            Public Logo Display Governance
                        </p>
                        <div className="mt-1 flex items-center gap-2">
                            <StatusBadge
                                value={isApproved ? 'approved' : 'private'}
                            />
                            {client.logo_publication_approved_at ? (
                                <span className="text-xs text-muted-foreground">
                                    Approved{' '}
                                    <AdminDate
                                        value={
                                            client.logo_publication_approved_at
                                        }
                                    />
                                </span>
                            ) : null}
                        </div>
                    </div>
                    <Can permission="clients.approve">
                        {!isApproved ? (
                            <ConfirmAction
                                label="Approve Public Logo Display"
                                message="Confirm written client permission exists to display this client logo publicly on Visual Vibe Media?"
                                onConfirm={() =>
                                    router.post(
                                        `/admin/clients/${client.id}/approve-logo`,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            />
                        ) : (
                            <ConfirmAction
                                label="Withdraw Logo Approval"
                                message="Immediately remove this client logo from public display eligibility?"
                                onConfirm={() =>
                                    router.post(
                                        `/admin/clients/${client.id}/withdraw-logo`,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            />
                        )}
                    </Can>
                </section>

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.patch(`/admin/clients/${client.id}`, {
                            preserveScroll: true,
                        });
                    }}
                    className="space-y-4 rounded-xl border border-border bg-card p-5"
                >
                    <div className="grid gap-4 md:grid-cols-2">
                        <Field
                            label="Client Name"
                            required
                            disabled={!canEdit}
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                        <div className="grid gap-2">
                            <Label>Industry</Label>
                            <select
                                disabled={!canEdit}
                                value={form.data.industry_id}
                                onChange={(e) =>
                                    form.setData('industry_id', e.target.value)
                                }
                                className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                            >
                                <option value="">None</option>
                                {industries.map((i) => (
                                    <option key={i.id} value={i.id}>
                                        {i.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <Field
                            label="Website URL (HTTPS)"
                            disabled={!canEdit}
                            value={form.data.website_url}
                            onChange={(e) =>
                                form.setData('website_url', e.target.value)
                            }
                        />
                        <div className="grid gap-2">
                            <Label>Account Status</Label>
                            <select
                                disabled={!canEdit}
                                value={form.data.status}
                                onChange={(e) =>
                                    form.setData('status', e.target.value)
                                }
                                className="h-12 rounded-md border border-input bg-card px-3 text-sm"
                            >
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="archived">Archived</option>
                            </select>
                        </div>
                    </div>
                    {canEdit ? (
                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                Save Client
                            </Button>
                        </div>
                    ) : null}
                </form>

                <section className="rounded-xl border border-border bg-card p-5">
                    <MediaAssignmentPicker
                        assignableType="client"
                        assignableId={client.id}
                        collectionKey="logo"
                        label="Client Logo Asset"
                        assignments={client.media_assignments}
                        mimePrefix="image/"
                        readOnly={!canEdit}
                    />
                </section>
            </div>
        </AdminShell>
    );
}
