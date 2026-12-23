import { Link } from '@inertiajs/react';
import AdminDate from '@/components/admin/date';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { Button } from '@/components/ui/button';

export default function EnquiryNotesPage({
    enquiry,
    notes,
}: {
    enquiry: { id: number; enquiry_reference: string; full_name: string };
    notes: Array<{
        id: number;
        note: string;
        note_type: string;
        author_name: string;
        created_at: string | null;
    }>;
}) {
    return (
        <AdminShell
            title={`Notes: ${enquiry.enquiry_reference}`}
            subtitle={enquiry.full_name}
            breadcrumbs={[
                { label: 'Enquiries', href: '/admin/enquiries' },
                {
                    label: enquiry.enquiry_reference,
                    href: `/admin/enquiries/${enquiry.id}`,
                },
                { label: 'Notes' },
            ]}
            actions={
                <Button size="sm" variant="outline" asChild>
                    <Link href={`/admin/enquiries/${enquiry.id}`}>
                        Back to Enquiry
                    </Link>
                </Button>
            }
        >
            <div className="space-y-3 rounded-xl border border-border bg-card p-5">
                {notes.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No notes recorded.
                    </p>
                ) : (
                    notes.map((n) => (
                        <div
                            key={n.id}
                            className="rounded-lg border border-border bg-background p-3 text-sm"
                        >
                            <p className="text-xs font-semibold text-obsidian">
                                {n.author_name} •{' '}
                                <AdminDate value={n.created_at} />
                            </p>
                            <p className="mt-1">{n.note}</p>
                        </div>
                    ))
                )}
            </div>
        </AdminShell>
    );
}
