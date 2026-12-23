import { router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import Can from '@/components/admin/can';
import ConfirmAction from '@/components/admin/confirm-action';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { MediaAssignmentPicker } from '@/components/admin/media-picker';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';
import type { MediaAssignmentView, Paginated } from '@/types/admin';

type PartnerRow = {
    id: number;
    name: string;
    partner_type: string;
    website_url: string | null;
    status: string;
    is_public: boolean;
    logo_approved: boolean;
    media_assignments: MediaAssignmentView[];
};

export default function PartnersIndex({
    partners,
}: {
    partners: Paginated<PartnerRow>;
}) {
    const canEdit = useAdminPermissions().has('partners.update');
    const [showCreate, setShowCreate] = useState(false);

    const form = useForm({
        name: '',
        partner_type: 'production',
        website_url: '',
        status: 'active',
    });

    return (
        <AdminShell
            title="Partners"
            subtitle="Manage agency partners and explicit partner logo publication approvals."
            breadcrumbs={[{ label: 'Partners' }]}
            actions={
                <Can permission="partners.create">
                    <Button
                        type="button"
                        size="sm"
                        onClick={() => setShowCreate((v) => !v)}
                    >
                        <Plus size={14} aria-hidden />
                        {showCreate ? 'Close' : 'New Partner'}
                    </Button>
                </Can>
            }
        >
            <div className="space-y-5">
                {showCreate ? (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post('/admin/partners', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    form.reset();
                                    setShowCreate(false);
                                },
                            });
                        }}
                        className="space-y-4 rounded-xl border border-border bg-card p-5"
                    >
                        <div className="grid gap-4 md:grid-cols-3">
                            <Field
                                label="Partner Name"
                                required
                                value={form.data.name}
                                onChange={(e) =>
                                    form.setData('name', e.target.value)
                                }
                            />
                            <Field
                                label="Partner Type"
                                value={form.data.partner_type}
                                onChange={(e) =>
                                    form.setData('partner_type', e.target.value)
                                }
                            />
                            <Field
                                label="Website URL (HTTPS)"
                                value={form.data.website_url}
                                onChange={(e) =>
                                    form.setData('website_url', e.target.value)
                                }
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
                                Create Partner
                            </Button>
                        </div>
                    </form>
                ) : null}

                {partners.data.length === 0 ? (
                    <div className="rounded-xl border border-border bg-card p-8 text-center text-sm text-muted-foreground">
                        No partners recorded yet.
                    </div>
                ) : (
                    <div className="space-y-4">
                        {partners.data.map((p) => (
                            <div
                                key={p.id}
                                className="space-y-3 rounded-xl border border-border bg-card p-5"
                            >
                                <div className="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p className="font-heading text-base font-semibold text-obsidian">
                                            {p.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {p.partner_type}{' '}
                                            {p.website_url
                                                ? `• ${p.website_url}`
                                                : ''}
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-2">
                                        <StatusBadge value={p.status} />
                                        <StatusBadge
                                            value={
                                                p.is_public && p.logo_approved
                                                    ? 'approved'
                                                    : 'private'
                                            }
                                        />
                                        <Can permission="partners.approve">
                                            {!(
                                                p.is_public && p.logo_approved
                                            ) ? (
                                                <ConfirmAction
                                                    label="Approve Logo"
                                                    message={`Approve public logo display for ${p.name}?`}
                                                    onConfirm={() =>
                                                        router.post(
                                                            `/admin/partners/${p.id}/approve-logo`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                />
                                            ) : (
                                                <ConfirmAction
                                                    label="Withdraw Approval"
                                                    message={`Immediately withdraw public logo permission for ${p.name}?`}
                                                    onConfirm={() =>
                                                        router.post(
                                                            `/admin/partners/${p.id}/withdraw-logo`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                />
                                            )}
                                        </Can>
                                    </div>
                                </div>
                                <MediaAssignmentPicker
                                    assignableType="partner"
                                    assignableId={p.id}
                                    collectionKey="logo"
                                    label="Partner Logo"
                                    assignments={p.media_assignments}
                                    mimePrefix="image/"
                                    readOnly={!canEdit}
                                />
                            </div>
                        ))}
                    </div>
                )}

                <Pagination data={partners} />
            </div>
        </AdminShell>
    );
}
