import { Link } from '@inertiajs/react';
import type { Paginated } from '@/types/admin';

export function Pagination<T>({ data }: { data: Paginated<T> }) {
    if (data.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Pagination"
            className="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4 text-sm"
        >
            <p className="text-muted-foreground">
                Showing page{' '}
                <span className="font-medium text-obsidian">
                    {data.current_page}
                </span>{' '}
                of{' '}
                <span className="font-medium text-obsidian">
                    {data.last_page}
                </span>{' '}
                ({data.total} total)
            </p>
            <div className="flex items-center gap-2">
                {data.prev_page_url ? (
                    <Link
                        href={data.prev_page_url}
                        preserveScroll
                        className="rounded border border-border bg-card px-3 py-1.5 text-xs font-medium text-obsidian hover:bg-muted"
                    >
                        Previous
                    </Link>
                ) : (
                    <span className="rounded border border-border/60 bg-muted px-3 py-1.5 text-xs text-muted-foreground">
                        Previous
                    </span>
                )}
                {data.next_page_url ? (
                    <Link
                        href={data.next_page_url}
                        preserveScroll
                        className="rounded border border-border bg-card px-3 py-1.5 text-xs font-medium text-obsidian hover:bg-muted"
                    >
                        Next
                    </Link>
                ) : (
                    <span className="rounded border border-border/60 bg-muted px-3 py-1.5 text-xs text-muted-foreground">
                        Next
                    </span>
                )}
            </div>
        </nav>
    );
}

export default Pagination;
