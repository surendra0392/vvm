import { Link, router, useForm } from '@inertiajs/react';
import {
    AlertTriangle,
    CalendarClock,
    CheckCircle2,
    Clock,
    Eye,
    History,
    Send,
    Sparkles,
} from 'lucide-react';
import { useState } from 'react';
import ConfirmAction from '@/components/admin/confirm-action';
import AdminDate from '@/components/admin/date';
import { StatusBadge } from '@/components/admin/status-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { EditorialContext } from '@/types/admin';

export default function EditorialWorkflowBar({
    editorial,
    previewUrl,
}: {
    editorial: EditorialContext;
    previewUrl?: string;
}) {
    const [panel, setPanel] = useState<
        'none' | 'submit' | 'schedule' | 'reschedule'
    >('none');
    const [selectedRevisionId, setSelectedRevisionId] = useState<string>(
        editorial.approved_revisions[0]
            ? String(editorial.approved_revisions[0].revision_id)
            : '',
    );

    const submitForm = useForm({
        assigned_reviewer_admin_id: '',
        submission_notes: '',
    });

    const scheduleForm = useForm({
        content_revision_id: editorial.approved_revisions[0]
            ? String(editorial.approved_revisions[0].revision_id)
            : '',
        scheduled_for: '',
        timezone: 'Asia/Kolkata',
    });

    const rescheduleForm = useForm({
        scheduled_for: '',
        timezone: 'Asia/Kolkata',
    });

    const baseUrl = `/admin/editorial/${editorial.type}/${editorial.id}`;
    const revisionsUrl = `/admin/revisions/${editorial.type}/${editorial.id}`;

    const handleSubmitReview = (e: React.FormEvent) => {
        e.preventDefault();
        submitForm.post(`${baseUrl}/submit-review`, {
            preserveScroll: true,
            onSuccess: () => {
                submitForm.reset();
                setPanel('none');
            },
        });
    };

    const handlePublishApproved = () => {
        if (!selectedRevisionId) return;
        router.post(
            `${baseUrl}/publish`,
            { content_revision_id: Number(selectedRevisionId) },
            { preserveScroll: true },
        );
    };

    const handleDirectPublish = () => {
        router.post(
            `${baseUrl}/publish`,
            { direct_publish: true },
            { preserveScroll: true },
        );
    };

    const handleSchedule = (e: React.FormEvent) => {
        e.preventDefault();
        scheduleForm.post(`${baseUrl}/schedule`, {
            preserveScroll: true,
            onSuccess: () => {
                scheduleForm.reset('scheduled_for');
                setPanel('none');
            },
        });
    };

    const handleReschedule = (e: React.FormEvent) => {
        e.preventDefault();
        if (!editorial.active_schedule) return;
        rescheduleForm.patch(
            `/admin/publication-schedule/${editorial.active_schedule.id}`,
            {
                preserveScroll: true,
                onSuccess: () => {
                    rescheduleForm.reset('scheduled_for');
                    setPanel('none');
                },
            },
        );
    };

    return (
        <section
            aria-label="Editorial and publication controls"
            className="space-y-4 rounded-xl border border-border bg-card p-4 sm:p-5"
        >
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div className="space-y-1.5">
                    <div className="flex flex-wrap items-center gap-2">
                        <StatusBadge value={editorial.status} />
                        {editorial.published_revision ? (
                            <span className="inline-flex items-center gap-1 rounded border border-success/30 bg-success/10 px-2 py-0.5 text-xs font-medium text-success">
                                <CheckCircle2 size={12} aria-hidden />
                                Live: v
                                {editorial.published_revision.version_number}
                            </span>
                        ) : (
                            <span className="rounded border border-border bg-muted px-2 py-0.5 text-xs text-muted-foreground">
                                Not yet published
                            </span>
                        )}
                        {editorial.has_unpublished_changes ? (
                            <span className="inline-flex items-center gap-1 rounded border border-warning/40 bg-warning/10 px-2 py-0.5 text-xs font-medium text-warning">
                                Working draft has unpublished edits
                            </span>
                        ) : null}
                        <span className="text-xs text-muted-foreground">
                            Lock v{editorial.lock_version}
                        </span>
                    </div>
                    {editorial.published_at ? (
                        <p className="text-xs text-muted-foreground">
                            Published at:{' '}
                            <AdminDate value={editorial.published_at} /> (IST)
                        </p>
                    ) : null}
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <Button variant="outline" size="sm" asChild>
                        <Link href={revisionsUrl}>
                            <History size={14} aria-hidden />
                            Revisions
                        </Link>
                    </Button>
                    {previewUrl ? (
                        <Button variant="outline" size="sm" asChild>
                            <Link href={previewUrl}>
                                <Eye size={14} aria-hidden />
                                Preview
                            </Link>
                        </Button>
                    ) : null}
                    {editorial.can.submit_review ? (
                        <Button
                            type="button"
                            variant="secondary"
                            size="sm"
                            onClick={() =>
                                setPanel(panel === 'submit' ? 'none' : 'submit')
                            }
                        >
                            <Send size={14} aria-hidden />
                            Submit for Review
                        </Button>
                    ) : null}
                    {editorial.can.schedule &&
                    editorial.approved_revisions.length > 0 ? (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                setPanel(
                                    panel === 'schedule' ? 'none' : 'schedule',
                                )
                            }
                        >
                            <CalendarClock size={14} aria-hidden />
                            Schedule
                        </Button>
                    ) : null}
                    {editorial.can.direct_publish ? (
                        <ConfirmAction
                            label="Direct Publish"
                            message="This creates a snapshot of the current working draft and publishes it live immediately (policy: authorized direct publication). Continue?"
                            onConfirm={handleDirectPublish}
                        />
                    ) : null}
                    {editorial.can.publish &&
                    editorial.status === 'published' ? (
                        <ConfirmAction
                            label="Unpublish"
                            message="Remove this content from public visibility and return it to draft?"
                            onConfirm={() =>
                                router.post(
                                    `${baseUrl}/unpublish`,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        />
                    ) : null}
                    {editorial.can.publish &&
                    editorial.status !== 'archived' ? (
                        <ConfirmAction
                            label="Archive"
                            message="Archive this content and cancel any pending publication schedules?"
                            onConfirm={() =>
                                router.post(
                                    `${baseUrl}/archive`,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        />
                    ) : null}
                    {editorial.can.publish &&
                    editorial.status === 'archived' ? (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                router.post(
                                    `${baseUrl}/restore`,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            Restore to Draft
                        </Button>
                    ) : null}
                </div>
            </div>

            {editorial.latest_review ? (
                <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border bg-background px-3 py-2.5 text-xs">
                    <div className="flex flex-wrap items-center gap-2">
                        <StatusBadge value={editorial.latest_review.status} />
                        <span className="font-medium text-obsidian">
                            Review #{editorial.latest_review.id} (v
                            {editorial.latest_review.version_number})
                        </span>
                        <span className="text-muted-foreground">
                            Submitted by{' '}
                            {editorial.latest_review.submitted_by ?? 'Admin'} on{' '}
                            <AdminDate
                                value={editorial.latest_review.submitted_at}
                            />
                        </span>
                        {editorial.latest_review.draft_moved_ahead ? (
                            <span className="rounded bg-warning/15 px-2 py-0.5 font-medium text-warning">
                                Working draft has newer edits not in this review
                            </span>
                        ) : null}
                    </div>
                    <Link
                        href={`/admin/reviews/${editorial.latest_review.id}`}
                        className="font-medium text-[#71511d] underline underline-offset-2 hover:text-obsidian"
                    >
                        Open review workspace
                    </Link>
                </div>
            ) : null}

            {editorial.active_schedule ? (
                <div className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-primary/40 bg-secondary/40 px-3 py-2.5 text-xs">
                    <div className="flex flex-wrap items-center gap-2">
                        <Clock
                            size={14}
                            aria-hidden
                            className="text-[#71511d]"
                        />
                        <span className="font-semibold text-obsidian">
                            Scheduled: v
                            {editorial.active_schedule.version_number}
                        </span>
                        <span>
                            for{' '}
                            <AdminDate
                                value={editorial.active_schedule.scheduled_for}
                            />{' '}
                            ({editorial.active_schedule.timezone})
                        </span>
                    </div>
                    {editorial.can.schedule ? (
                        <div className="flex items-center gap-2">
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    setPanel(
                                        panel === 'reschedule'
                                            ? 'none'
                                            : 'reschedule',
                                    )
                                }
                            >
                                Reschedule
                            </Button>
                            <ConfirmAction
                                label="Cancel Schedule"
                                message="Cancel this scheduled publication? Live content will remain unchanged."
                                onConfirm={() =>
                                    router.delete(
                                        `/admin/publication-schedule/${editorial.active_schedule?.id}`,
                                        { preserveScroll: true },
                                    )
                                }
                            />
                        </div>
                    ) : null}
                </div>
            ) : null}

            {editorial.can.publish &&
            editorial.approved_revisions.length > 0 ? (
                <div className="flex flex-wrap items-end gap-3 rounded-lg border border-success/30 bg-success/5 p-3">
                    <div className="min-w-52 flex-1">
                        <Label
                            htmlFor={`pub-rev-${editorial.type}-${editorial.id}`}
                            className="text-xs font-semibold text-obsidian"
                        >
                            Publish Approved Revision
                        </Label>
                        <select
                            id={`pub-rev-${editorial.type}-${editorial.id}`}
                            value={selectedRevisionId}
                            onChange={(e) =>
                                setSelectedRevisionId(e.target.value)
                            }
                            className="mt-1 h-9 w-full rounded-md border border-input bg-card px-3 text-sm"
                        >
                            {editorial.approved_revisions.map((rev) => (
                                <option
                                    key={rev.revision_id}
                                    value={rev.revision_id}
                                >
                                    v{rev.version_number} —{' '}
                                    {rev.change_summary || 'Approved snapshot'}
                                </option>
                            ))}
                        </select>
                    </div>
                    <Button
                        type="button"
                        size="sm"
                        onClick={handlePublishApproved}
                        disabled={
                            !selectedRevisionId ||
                            editorial.validation_issues.length > 0
                        }
                    >
                        <Sparkles size={14} aria-hidden />
                        Publish Approved v
                        {editorial.approved_revisions.find(
                            (r) => String(r.revision_id) === selectedRevisionId,
                        )?.version_number ?? ''}
                    </Button>
                </div>
            ) : null}

            {editorial.validation_issues.length > 0 ? (
                <div
                    role="alert"
                    className="rounded-lg border border-warning/40 bg-warning/10 p-3 text-xs"
                >
                    <p className="mb-1.5 flex items-center gap-1.5 font-semibold text-obsidian">
                        <AlertTriangle
                            size={14}
                            aria-hidden
                            className="text-warning"
                        />
                        Publication readiness checks (
                        {editorial.validation_issues.length})
                    </p>
                    <ul className="list-disc space-y-1 pl-5 text-foreground">
                        {editorial.validation_issues.map((issue, idx) => (
                            <li key={`${issue.field}-${idx}`}>
                                {issue.section ? (
                                    <span className="font-medium">
                                        [{issue.section}]
                                    </span>
                                ) : null}{' '}
                                <span className="font-medium">
                                    {issue.field}:
                                </span>{' '}
                                {issue.message}
                            </li>
                        ))}
                    </ul>
                </div>
            ) : null}

            {panel === 'submit' ? (
                <form
                    onSubmit={handleSubmitReview}
                    className="space-y-3 rounded-lg border border-border bg-background p-4"
                >
                    <h4 className="text-sm font-semibold text-obsidian">
                        Submit Working Draft for Editorial Review
                    </h4>
                    <p className="text-xs text-muted-foreground">
                        An immutable snapshot of the current working draft will
                        be locked for review. Later edits will not alter the
                        submitted revision.
                    </p>
                    <div className="grid gap-3 md:grid-cols-2">
                        <div>
                            <Label htmlFor="review-assignee">
                                Assign Reviewer (optional)
                            </Label>
                            <select
                                id="review-assignee"
                                value={
                                    submitForm.data.assigned_reviewer_admin_id
                                }
                                onChange={(e) =>
                                    submitForm.setData(
                                        'assigned_reviewer_admin_id',
                                        e.target.value,
                                    )
                                }
                                className="mt-1 h-10 w-full rounded-md border border-input bg-card px-3 text-sm"
                            >
                                <option value="">Any eligible reviewer</option>
                                {editorial.eligible_reviewers.map((r) => (
                                    <option key={r.id} value={r.id}>
                                        {r.name}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <Label htmlFor="review-notes">
                                Submission Notes
                            </Label>
                            <Input
                                id="review-notes"
                                value={submitForm.data.submission_notes}
                                onChange={(e) =>
                                    submitForm.setData(
                                        'submission_notes',
                                        e.target.value,
                                    )
                                }
                                placeholder="Summarize what changed for the reviewer"
                                className="mt-1 bg-card"
                            />
                        </div>
                    </div>
                    <div className="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => setPanel('none')}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            size="sm"
                            disabled={submitForm.processing}
                        >
                            Submit Revision
                        </Button>
                    </div>
                </form>
            ) : null}

            {panel === 'schedule' ? (
                <form
                    onSubmit={handleSchedule}
                    className="space-y-3 rounded-lg border border-border bg-background p-4"
                >
                    <h4 className="text-sm font-semibold text-obsidian">
                        Schedule Approved Revision (Asia/Kolkata — stored in
                        UTC)
                    </h4>
                    <div className="grid gap-3 md:grid-cols-2">
                        <div>
                            <Label htmlFor="sched-rev">Approved Revision</Label>
                            <select
                                id="sched-rev"
                                value={scheduleForm.data.content_revision_id}
                                onChange={(e) =>
                                    scheduleForm.setData(
                                        'content_revision_id',
                                        e.target.value,
                                    )
                                }
                                className="mt-1 h-10 w-full rounded-md border border-input bg-card px-3 text-sm"
                                required
                            >
                                {editorial.approved_revisions.map((rev) => (
                                    <option
                                        key={rev.revision_id}
                                        value={rev.revision_id}
                                    >
                                        v{rev.version_number} —{' '}
                                        {rev.change_summary ||
                                            'Approved snapshot'}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <Label htmlFor="sched-dt">
                                Publish Date & Time (IST)
                            </Label>
                            <Input
                                id="sched-dt"
                                type="datetime-local"
                                value={scheduleForm.data.scheduled_for}
                                onChange={(e) =>
                                    scheduleForm.setData(
                                        'scheduled_for',
                                        e.target.value,
                                    )
                                }
                                className="mt-1 bg-card"
                                required
                            />
                        </div>
                    </div>
                    <div className="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => setPanel('none')}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            size="sm"
                            disabled={scheduleForm.processing}
                        >
                            Confirm Schedule
                        </Button>
                    </div>
                </form>
            ) : null}

            {panel === 'reschedule' && editorial.active_schedule ? (
                <form
                    onSubmit={handleReschedule}
                    className="space-y-3 rounded-lg border border-border bg-background p-4"
                >
                    <h4 className="text-sm font-semibold text-obsidian">
                        Reschedule v{editorial.active_schedule.version_number}{' '}
                        (Asia/Kolkata)
                    </h4>
                    <div className="max-w-sm">
                        <Label htmlFor="resched-dt">
                            New Date & Time (IST)
                        </Label>
                        <Input
                            id="resched-dt"
                            type="datetime-local"
                            value={rescheduleForm.data.scheduled_for}
                            onChange={(e) =>
                                rescheduleForm.setData(
                                    'scheduled_for',
                                    e.target.value,
                                )
                            }
                            className="mt-1 bg-card"
                            required
                        />
                    </div>
                    <div className="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => setPanel('none')}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="submit"
                            size="sm"
                            disabled={rescheduleForm.processing}
                        >
                            Save New Schedule
                        </Button>
                    </div>
                </form>
            ) : null}
        </section>
    );
}
