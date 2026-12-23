import { Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CalendarClock,
    CheckCircle2,
    Eye,
    RotateCcw,
    Sparkles,
    XCircle,
} from 'lucide-react';
import { useState } from 'react';
import AdminDate from '@/components/admin/date';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import RevisionDiffView from '@/components/admin/revision-diff-view';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { RevisionDiff } from '@/types/admin';

type ReviewDetail = {
    id: number;
    reviewable_type: string;
    reviewable_id: number;
    content_title: string;
    content_revision_id: number;
    version_number: number;
    published_version_number: number | null;
    status: string;
    submitted_by: string;
    assigned_reviewer: string | null;
    reviewed_by: string | null;
    submission_notes: string | null;
    review_notes: string | null;
    submitted_at: string;
    reviewed_at: string | null;
    snapshot: Record<string, unknown>;
    working_draft_moved_ahead: boolean;
};

export default function ContentReviewShow({
    review,
    diff,
    validationIssues,
    permissions,
}: {
    review: ReviewDetail;
    diff: RevisionDiff | null;
    validationIssues: Array<{
        field: string;
        section: string | null;
        message: string;
    }>;
    permissions: {
        canApprove: boolean;
        canReject: boolean;
        canRevoke: boolean;
        canPublish: boolean;
        canSchedule: boolean;
    };
}) {
    const [notes, setNotes] = useState('');
    const [revokeReason, setRevokeReason] = useState('');
    const scheduleForm = useForm({
        content_revision_id: review.content_revision_id,
        scheduled_for: '',
        timezone: 'Asia/Kolkata',
    });

    const act = (action: 'approve' | 'request-changes' | 'reject') => {
        router.post(
            `/admin/reviews/${review.id}/${action}`,
            { review_notes: notes },
            { preserveScroll: true },
        );
    };

    return (
        <AdminShell
            title={`Review #${review.id}: ${review.content_title}`}
            subtitle={`Immutable snapshot v${review.version_number} (${review.reviewable_type} #${review.reviewable_id})`}
            breadcrumbs={[
                { label: 'Content Reviews', href: '/admin/reviews' },
                { label: `Review #${review.id}` },
            ]}
            actions={
                <div className="flex flex-wrap gap-2">
                    {review.reviewable_type === 'page' ? (
                        <Button size="sm" variant="outline" asChild>
                            <Link
                                href={`/admin/pages/${review.reviewable_id}/preview?revision=${review.content_revision_id}`}
                            >
                                <Eye size={14} aria-hidden />
                                Preview Submitted v{review.version_number}
                            </Link>
                        </Button>
                    ) : null}
                    <Button size="sm" variant="outline" asChild>
                        <Link
                            href={`/admin/revisions/${review.reviewable_type}/${review.reviewable_id}`}
                        >
                            Revision History
                        </Link>
                    </Button>
                </div>
            }
        >
            <div className="space-y-6">
                <section className="grid gap-4 rounded-xl border border-border bg-card p-5 md:grid-cols-4">
                    <div>
                        <p className="text-xs text-muted-foreground">Status</p>
                        <div className="mt-1">
                            <StatusBadge value={review.status} />
                        </div>
                    </div>
                    <div>
                        <p className="text-xs text-muted-foreground">
                            Submitted By
                        </p>
                        <p className="mt-1 text-sm font-semibold text-obsidian">
                            {review.submitted_by}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            <AdminDate value={review.submitted_at} />
                        </p>
                    </div>
                    <div>
                        <p className="text-xs text-muted-foreground">
                            Live Published Revision
                        </p>
                        <p className="mt-1 text-sm font-semibold text-obsidian">
                            {review.published_version_number
                                ? `v${review.published_version_number}`
                                : 'None live'}
                        </p>
                    </div>
                    <div>
                        <p className="text-xs text-muted-foreground">
                            Reviewer
                        </p>
                        <p className="mt-1 text-sm font-semibold text-obsidian">
                            {review.reviewed_by ??
                                review.assigned_reviewer ??
                                'Any eligible reviewer'}
                        </p>
                    </div>
                </section>

                {review.working_draft_moved_ahead ? (
                    <div
                        role="alert"
                        className="flex items-start gap-2.5 rounded-xl border border-warning/40 bg-warning/10 p-4 text-sm text-obsidian"
                    >
                        <AlertTriangle
                            size={18}
                            aria-hidden
                            className="mt-0.5 shrink-0 text-warning"
                        />
                        <p>
                            The working draft has been edited since revision v
                            {review.version_number} was submitted. You are
                            inspecting the exact immutable submitted snapshot —
                            later working edits are NOT included in this review.
                        </p>
                    </div>
                ) : null}

                {review.submission_notes || review.review_notes ? (
                    <section className="grid gap-4 rounded-xl border border-border bg-card p-5 md:grid-cols-2">
                        <div>
                            <h2 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                Submitter Notes
                            </h2>
                            <p className="mt-1.5 text-sm text-foreground">
                                {review.submission_notes ||
                                    'No notes provided.'}
                            </p>
                        </div>
                        <div>
                            <h2 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                Review Decision Notes
                            </h2>
                            <p className="mt-1.5 text-sm text-foreground">
                                {review.review_notes || 'Pending review.'}
                            </p>
                        </div>
                    </section>
                ) : null}

                {validationIssues.length > 0 ? (
                    <section
                        role="alert"
                        className="rounded-xl border border-warning/40 bg-warning/10 p-4 text-sm"
                    >
                        <h2 className="font-semibold text-obsidian">
                            Publication Validation Issues (
                            {validationIssues.length})
                        </h2>
                        <ul className="mt-2 list-disc space-y-1 pl-5 text-xs text-foreground">
                            {validationIssues.map((issue, idx) => (
                                <li key={`${issue.field}-${idx}`}>
                                    {issue.section ? `[${issue.section}] ` : ''}
                                    <strong>{issue.field}:</strong>{' '}
                                    {issue.message}
                                </li>
                            ))}
                        </ul>
                    </section>
                ) : null}

                {permissions.canApprove || permissions.canReject ? (
                    <section className="space-y-4 rounded-xl border border-border bg-card p-5">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Reviewer Decision for v{review.version_number}
                        </h2>
                        <div>
                            <Label htmlFor="reviewer-notes">
                                Review Notes (required when requesting changes
                                or rejecting)
                            </Label>
                            <textarea
                                id="reviewer-notes"
                                rows={3}
                                value={notes}
                                onChange={(e) => setNotes(e.target.value)}
                                className="mt-1 w-full rounded-md border border-input bg-background p-3 text-sm"
                                placeholder="Record approval verification notes or specific required corrections..."
                            />
                        </div>
                        <div className="flex flex-wrap gap-2">
                            {permissions.canApprove ? (
                                <Button
                                    type="button"
                                    onClick={() => act('approve')}
                                >
                                    <CheckCircle2 size={15} aria-hidden />
                                    Approve Revision v{review.version_number}
                                </Button>
                            ) : null}
                            {permissions.canReject ? (
                                <>
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        onClick={() => act('request-changes')}
                                    >
                                        <RotateCcw size={15} aria-hidden />
                                        Request Changes
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="destructive"
                                        onClick={() => act('reject')}
                                    >
                                        <XCircle size={15} aria-hidden />
                                        Reject Revision
                                    </Button>
                                </>
                            ) : null}
                        </div>
                    </section>
                ) : null}

                {permissions.canPublish ||
                permissions.canSchedule ||
                permissions.canRevoke ? (
                    <section className="space-y-4 rounded-xl border border-success/30 bg-card p-5">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Approved Revision Release Actions
                        </h2>
                        <div className="flex flex-wrap items-end gap-4">
                            {permissions.canPublish ? (
                                <Button
                                    type="button"
                                    disabled={validationIssues.length > 0}
                                    onClick={() =>
                                        router.post(
                                            `/admin/editorial/${review.reviewable_type}/${review.reviewable_id}/publish`,
                                            {
                                                content_revision_id:
                                                    review.content_revision_id,
                                            },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <Sparkles size={15} aria-hidden />
                                    Publish Approved v{
                                        review.version_number
                                    }{' '}
                                    Now
                                </Button>
                            ) : null}

                            {permissions.canSchedule ? (
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        scheduleForm.post(
                                            `/admin/editorial/${review.reviewable_type}/${review.reviewable_id}/schedule`,
                                            { preserveScroll: true },
                                        );
                                    }}
                                    className="flex flex-wrap items-end gap-2"
                                >
                                    <div>
                                        <Label htmlFor="rev-sched-dt">
                                            Schedule Publication (IST)
                                        </Label>
                                        <Input
                                            id="rev-sched-dt"
                                            type="datetime-local"
                                            required
                                            value={
                                                scheduleForm.data.scheduled_for
                                            }
                                            onChange={(e) =>
                                                scheduleForm.setData(
                                                    'scheduled_for',
                                                    e.target.value,
                                                )
                                            }
                                            className="mt-1 bg-background"
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        variant="outline"
                                        disabled={
                                            scheduleForm.processing ||
                                            validationIssues.length > 0
                                        }
                                    >
                                        <CalendarClock size={15} aria-hidden />
                                        Schedule
                                    </Button>
                                </form>
                            ) : null}
                        </div>

                        {permissions.canRevoke ? (
                            <div className="flex flex-wrap items-end gap-2 border-t border-border pt-4">
                                <div className="min-w-64 flex-1">
                                    <Label htmlFor="revoke-reason">
                                        Revoke Approval Reason
                                    </Label>
                                    <Input
                                        id="revoke-reason"
                                        value={revokeReason}
                                        onChange={(e) =>
                                            setRevokeReason(e.target.value)
                                        }
                                        placeholder="Explain why approval is being revoked..."
                                        className="mt-1 bg-background"
                                    />
                                </div>
                                <Button
                                    type="button"
                                    variant="destructive"
                                    disabled={!revokeReason.trim()}
                                    onClick={() =>
                                        router.post(
                                            `/admin/reviews/${review.id}/revoke`,
                                            { reason: revokeReason },
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    Revoke Approval
                                </Button>
                            </div>
                        ) : null}
                    </section>
                ) : null}

                {diff ? (
                    <section className="space-y-3">
                        <h2 className="font-heading text-base font-semibold text-obsidian">
                            Comparison vs Currently Published Revision
                        </h2>
                        <RevisionDiffView diff={diff} />
                    </section>
                ) : (
                    <section className="rounded-xl border border-border bg-card p-5">
                        <h2 className="mb-3 font-heading text-base font-semibold text-obsidian">
                            Submitted Revision Snapshot Summary (Initial
                            Publication)
                        </h2>
                        <dl className="grid gap-3 text-xs sm:grid-cols-2">
                            {Object.entries(
                                (review.snapshot.attributes as Record<
                                    string,
                                    unknown
                                >) ?? {},
                            ).map(([k, v]) => (
                                <div
                                    key={k}
                                    className="rounded border border-border bg-background p-2.5"
                                >
                                    <dt className="font-semibold text-muted-foreground">
                                        {k}
                                    </dt>
                                    <dd className="mt-1 break-words text-foreground">
                                        {typeof v === 'object'
                                            ? JSON.stringify(v)
                                            : String(v ?? '—')}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    </section>
                )}
            </div>
        </AdminShell>
    );
}
