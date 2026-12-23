import { ChevronRight } from 'lucide-react';
import { PublicLink } from '@/components/public/buttons/public-link';
import { cn } from '@/lib/utils';
import type { PublicBreadcrumbItem } from '@/types/public';

export function Breadcrumbs({
    items,
    tone = 'dark',
    className,
}: {
    items: PublicBreadcrumbItem[];
    tone?: 'dark' | 'light';
    className?: string;
}) {
    void tone;
    if (items.length === 0) {
        return null;
    }

    return (
        <nav aria-label="Breadcrumb" className={cn('w-full', className)}>
            <ol className="flex flex-wrap items-center gap-1.5 text-xs">
                {items.map((item, idx) => {
                    const isLast = idx === items.length - 1;
                    return (
                        <li
                            key={`${item.label}-${idx}`}
                            className="inline-flex items-center gap-1.5"
                        >
                            {idx > 0 ? (
                                <ChevronRight
                                    className="h-3.5 w-3.5 text-gold/55"
                                    aria-hidden="true"
                                />
                            ) : null}

                            {isLast ||
                            !item.href ||
                            item.available === false ? (
                                <span
                                    aria-current={isLast ? 'page' : undefined}
                                    className={
                                        isLast
                                            ? 'font-medium text-gold'
                                            : 'text-[#a9a398]'
                                    }
                                >
                                    {item.label}
                                </span>
                            ) : (
                                <PublicLink
                                    href={item.href}
                                    available={true}
                                    className="text-[#a9a398] transition-colors hover:text-ivory"
                                >
                                    {item.label}
                                </PublicLink>
                            )}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
