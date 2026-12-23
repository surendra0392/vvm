import { Link } from '@inertiajs/react';
import AdminDate from '@/components/admin/date';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import { Button } from '@/components/ui/button';

export default function EnquiryCommunicationsPage({
    enquiry,
    communications,
}: {
    enquiry: { id: number; enquiry_reference: string; full_name: string };
    communications: Array<{
        id: number;
        channel: string;
        direction: string;
        summary: string;
        author_name: string;
        occurred_at: string;
    }>;
}) {
    return (
        <AdminShell
            title={`Communications: ${enquiry.enquiry_reference}`}
            subtitle={enquiry.full_name}
            breadcrumbs={[
                { label: 'Enquiries', href: '/admin/enquiries' },
                {
                    label: enquiry.enquiry_reference,
                    href: `/admin/enquiries/${enquiry.id}`,
                },
                { label: 'Communications' },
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
                {communications.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No communication entries logged yet.
                    </p>
                ) : (
                    communications.map((c) => (
                        <div
                            key={c.id}
                            className="rounded-lg border border-border bg-background p-3 text-sm"
                        >
                            <p className="text-xs font-semibold text-obsidian capitalize">
                                {c.direction} {c.channel} • {c.author_name} •{' '}
                                <AdminDate value={c.occurred_at} />
                            </p>
                            <p className="mt-1">{c.summary}</p>
                        </div>
                    ))
                )}
            </div>
        </AdminShell>
    );
}
