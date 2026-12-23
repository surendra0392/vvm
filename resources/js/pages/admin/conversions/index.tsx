import { Link } from '@inertiajs/react';
import AdminDate from '@/components/admin/date';
import { AdminShell } from '@/components/admin/layout/admin-shell';
import Pagination from '@/components/admin/pagination';
import { StatusBadge } from '@/components/admin/status-badge';
import type { Paginated } from '@/types/admin';

type ConversionRow = {
    id: number;
    enquiry_id: number;
    enquiry_reference: string | null;
    client_id: number;
    client_name: string | null;
    client_is_public: boolean;
    film_campaign_id: number | null;
    film_campaign_title: string | null;
    film_campaign_publication_status: string | null;
    converted_by: string;
    converted_at: string;
};

export default function ConversionsIndex({
    conversions,
}: {
    conversions: Paginated<ConversionRow>;
}) {
    return (
        <AdminShell
            title="Client & Campaign Conversions"
            subtitle="Audit log of won CRM enquiries converted into private client accounts and draft film campaigns."
            breadcrumbs={[{ label: 'Conversions' }]}
        >
            <div className="space-y-5">
                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full min-w-[760px] text-left text-sm">
                        <thead className="border-b border-border bg-background text-xs tracking-wide text-muted-foreground uppercase">
                            <tr>
                                <th className="px-4 py-3">Enquiry</th>
                                <th className="px-4 py-3">Client Created</th>
                                <th className="px-4 py-3">Film Campaign</th>
                                <th className="px-4 py-3">Converted By</th>
                                <th className="px-4 py-3">Timestamp (IST)</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {conversions.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="px-4 py-8 text-center text-sm text-muted-foreground"
                                    >
                                        No client conversions recorded yet.
                                    </td>
                                </tr>
                            ) : (
                                conversions.data.map((c) => (
                                    <tr key={c.id}>
                                        <td className="px-4 py-3 text-xs">
                                            <Link
                                                href={`/admin/enquiries/${c.enquiry_id}`}
                                                className="font-semibold text-obsidian hover:underline"
                                            >
                                                {c.enquiry_reference ??
                                                    `#${c.enquiry_id}`}
                                            </Link>
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            <Link
                                                href={`/admin/clients/${c.client_id}`}
                                                className="font-medium text-[#71511d] hover:underline"
                                            >
                                                {c.client_name}
                                            </Link>{' '}
                                            <StatusBadge
                                                value={
                                                    c.client_is_public
                                                        ? 'public'
                                                        : 'private'
                                                }
                                            />
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {c.film_campaign_id ? (
                                                <Link
                                                    href={`/admin/film-campaigns/${c.film_campaign_id}`}
                                                    className="font-medium text-[#71511d] hover:underline"
                                                >
                                                    {c.film_campaign_title}
                                                </Link>
                                            ) : (
                                                <span className="text-muted-foreground">
                                                    —
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-xs">
                                            {c.converted_by}
                                        </td>
                                        <td className="px-4 py-3 text-xs text-muted-foreground">
                                            <AdminDate value={c.converted_at} />
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                <Pagination data={conversions} />
            </div>
        </AdminShell>
    );
}
