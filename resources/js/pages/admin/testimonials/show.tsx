import { router, useForm } from '@inertiajs/react';
import Can from '@/components/admin/can';
import ConfirmAction from '@/components/admin/confirm-action';
import EditorialWorkflowBar from '@/components/admin/editorial-workflow-bar';
import Field from '@/components/admin/field';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { MediaAssignmentPicker } from '@/components/admin/media-picker';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { useAdminPermissions } from '@/hooks/use-admin-permissions';
import type { EditorialContext, MediaAssignmentView } from '@/types/admin';

type TestimonialDetail = {
    id: number;
    author_name: string;
    author_designation: string | null;
    organization_name: string | null;
    testimonial: string;
    rating: number | null;
    source_url: string | null;
    approval_status: string;
    is_featured: boolean;
    status: string;
    lock_version: number;
    media_assignments: MediaAssignmentView[];
};

export default function TestimonialShow({
    testimonial,
    editorial,
}: {
    testimonial: TestimonialDetail;
    editorial: EditorialContext;
}) {
    const canEdit = useAdminPermissions().has('testimonials.update');

    const form = useForm({
        author_name: testimonial.author_name,
        author_designation: testimonial.author_designation ?? '',
        organization_name: testimonial.organization_name ?? '',
        testimonial: testimonial.testimonial,
        rating: testimonial.rating ? String(testimonial.rating) : '',
        source_url: testimonial.source_url ?? '',
        is_featured: testimonial.is_featured,
        lock_version: testimonial.lock_version,
    });

    return (
        <AdminShell
            title={testimonial.author_name}
            subtitle="Editing a testimonial quote invalidates prior consent approval until explicitly re-approved."
            breadcrumbs={[
                { label: 'Testimonials', href: '/admin/testimonials' },
                { label: testimonial.author_name },
            ]}
        >
            <div className="space-y-6">
                <section className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-border bg-card p-5">
                    <div className="flex items-center gap-3">
                        <span className="text-xs font-medium text-muted-foreground">
                            Client Consent Status:
                        </span>
                        <StatusBadge value={testimonial.approval_status} />
                    </div>
                    <Can permission="testimonials.approve">
                        {testimonial.approval_status !== 'approved' ? (
                            <ConfirmAction
                                label="Approve Consent"
                                message="Confirm verified client approval exists to publish this testimonial?"
                                onConfirm={() =>
                                    router.post(
                                        `/admin/testimonials/${testimonial.id}/approve`,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            />
                        ) : (
                            <ConfirmAction
                                label="Withdraw Consent"
                                message="Immediately withdraw public consent and exclude this testimonial from public rendering?"
                                onConfirm={() =>
                                    router.post(
                                        `/admin/testimonials/${testimonial.id}/withdraw-approval`,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            />
                        )}
                    </Can>
                </section>

                <EditorialWorkflowBar editorial={editorial} />

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.patch(`/admin/testimonials/${testimonial.id}`, {
                            preserveScroll: true,
                        });
                    }}
                    className="space-y-4 rounded-xl border border-border bg-card p-5"
                >
                    <div className="grid gap-4 md:grid-cols-2">
                        <Field
                            label="Author Name"
                            required
                            disabled={!canEdit}
                            value={form.data.author_name}
                            onChange={(e) =>
                                form.setData('author_name', e.target.value)
                            }
                        />
                        <Field
                            label="Designation"
                            disabled={!canEdit}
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
                            disabled={!canEdit}
                            value={form.data.organization_name}
                            onChange={(e) =>
                                form.setData(
                                    'organization_name',
                                    e.target.value,
                                )
                            }
                        />
                        <Field
                            label="Source URL (HTTPS)"
                            disabled={!canEdit}
                            value={form.data.source_url}
                            onChange={(e) =>
                                form.setData('source_url', e.target.value)
                            }
                        />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="edit-quote">Testimonial Quote</Label>
                        <textarea
                            id="edit-quote"
                            rows={4}
                            disabled={!canEdit}
                            value={form.data.testimonial}
                            onChange={(e) =>
                                form.setData('testimonial', e.target.value)
                            }
                            className="w-full rounded-md border border-input bg-background p-3 text-sm"
                        />
                    </div>
                    {canEdit ? (
                        <div className="flex justify-end">
                            <Button type="submit" disabled={form.processing}>
                                Save Testimonial Draft
                            </Button>
                        </div>
                    ) : null}
                </form>

                <section className="rounded-xl border border-border bg-card p-5">
                    <MediaAssignmentPicker
                        assignableType="testimonial"
                        assignableId={testimonial.id}
                        collectionKey="avatar"
                        label="Author Portrait / Avatar"
                        assignments={testimonial.media_assignments}
                        mimePrefix="image/"
                        readOnly={!canEdit}
                    />
                </section>
            </div>
        </AdminShell>
    );
}
