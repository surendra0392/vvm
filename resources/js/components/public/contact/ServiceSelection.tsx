import { Film } from 'lucide-react';
import { PublicMultiSelect } from '@/components/public/forms/form-primitives';
import type { ContactServiceOption } from '@/types/contact';

export function ServiceSelection({
    services,
    selectedIds,
    onChange,
    onSwitchToFilmEnquiry,
    error,
}: {
    services: ContactServiceOption[];
    selectedIds: number[];
    onChange: (nextIds: number[]) => void;
    onSwitchToFilmEnquiry?: () => void;
    error?: string;
}) {
    const filmService = services.find(
        (s) => s.slug === 'film-entertainment-promotions',
    );
    const filmSelected =
        filmService !== undefined && selectedIds.includes(filmService.id);

    return (
        <div className="space-y-3">
            <PublicMultiSelect
                legend="Interested Service or Services"
                options={services.map((s) => ({
                    value: String(s.id),
                    label: s.name,
                }))}
                selected={selectedIds.map(String)}
                onChange={(vals) =>
                    onChange(vals.map(Number).filter((n) => n > 0))
                }
                helpText="Select one or more published Visual Vibe Media services. Your first selection acts as the primary service."
                error={error}
                theme="light"
            />

            {filmSelected && onSwitchToFilmEnquiry ? (
                <div className="flex flex-wrap items-center justify-between gap-3 border border-gold/30 bg-[#18150f] px-4 py-3 text-xs text-ivory">
                    <div className="flex items-center gap-2">
                        <Film
                            className="h-4 w-4 shrink-0 text-gold"
                            aria-hidden="true"
                        />
                        <span>
                            Need dedicated fields for film title, release type
                            and promotional stages?
                        </span>
                    </div>
                    <button
                        type="button"
                        onClick={onSwitchToFilmEnquiry}
                        className="font-semibold text-gold underline underline-offset-4 hover:text-champagne"
                    >
                        Switch to Film Promotion Form
                    </button>
                </div>
            ) : null}
        </div>
    );
}
