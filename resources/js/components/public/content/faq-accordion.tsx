import { Plus } from 'lucide-react';
import { useId, useState } from 'react';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import { cn } from '@/lib/utils';
import type { PublicFaqItem } from '@/types/public';

export function FaqAccordion({
    items,
    allowMultiple = false,
    defaultOpenIndex = 0,
    theme = 'dark',
    className,
}: {
    items: PublicFaqItem[];
    allowMultiple?: boolean;
    defaultOpenIndex?: number | null;
    theme?: 'dark' | 'light';
    className?: string;
}) {
    void theme;
    const baseId = useId();
    const [openIds, setOpenIds] = useState<Array<string | number>>(() =>
        defaultOpenIndex !== null && items[defaultOpenIndex]
            ? [items[defaultOpenIndex].id]
            : [],
    );

    if (items.length === 0) {
        return null;
    }

    const toggle = (id: string | number) => {
        setOpenIds((prev) => {
            const exists = prev.includes(id);
            if (exists) {
                return prev.filter((item) => item !== id);
            }
            return allowMultiple ? [...prev, id] : [id];
        });
    };

    return (
        <div
            className={cn(
                'divide-y divide-white/10 border-y border-white/10',
                className,
            )}
        >
            {items.map((faq, idx) => {
                const isOpen = openIds.includes(faq.id);
                const buttonId = `${baseId}-btn-${faq.id}`;
                const panelId = `${baseId}-panel-${faq.id}`;

                return (
                    <div
                        key={faq.id}
                        className={cn(
                            'transition-colors duration-300',
                            isOpen && 'bg-[#141310]/70',
                        )}
                    >
                        <h3 className="m-0">
                            <button
                                id={buttonId}
                                type="button"
                                aria-expanded={isOpen}
                                aria-controls={panelId}
                                onClick={() => toggle(faq.id)}
                                className="group flex w-full items-center justify-between gap-5 px-2 py-6 text-left font-display text-base font-semibold text-ivory transition-colors hover:text-gold sm:px-4 sm:text-lg"
                            >
                                <span className="flex items-start gap-4">
                                    <span
                                        aria-hidden="true"
                                        className="mt-1 font-display text-[11px] font-bold tracking-[0.2em] text-gold/75 tabular-nums"
                                    >
                                        {String(idx + 1).padStart(2, '0')}
                                    </span>
                                    <span>{faq.question}</span>
                                </span>
                                <span
                                    aria-hidden="true"
                                    className={cn(
                                        'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-gold/35 text-gold transition-all duration-300',
                                        isOpen
                                            ? 'rotate-45 border-gold bg-gold text-obsidian'
                                            : 'group-hover:border-gold',
                                    )}
                                >
                                    <Plus className="h-4 w-4" />
                                </span>
                            </button>
                        </h3>

                        <div
                            id={panelId}
                            role="region"
                            aria-labelledby={buttonId}
                            hidden={!isOpen}
                            className="px-2 pb-6 pl-10 sm:px-4 sm:pl-13"
                        >
                            <RichTextRenderer
                                nodes={faq.answer_nodes}
                                theme="dark"
                            />
                        </div>
                    </div>
                );
            })}
        </div>
    );
}
