import { Star } from 'lucide-react';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { Tilt3DCard } from '@/components/public/motion/tilt-3d-card';
import { cn } from '@/lib/utils';
import type { PublicTestimonialItem } from '@/types/public';

export function TestimonialCard({
    item,
    theme = 'dark',
    className,
}: {
    item: PublicTestimonialItem;
    theme?: 'dark' | 'light';
    className?: string;
}) {
    void theme;
    const attribution = [item.author_designation, item.organization_name]
        .filter(Boolean)
        .join(', ');

    return (
        <Tilt3DCard
            maxTilt={4}
            showReticle
            className={cn(
                'flex h-full flex-col justify-between gap-7 border border-gold/20 bg-[#12110f] p-7 sm:p-9',
                className,
            )}
        >
            <figure className="relative z-10 flex h-full flex-col justify-between gap-7">
                <div>
                    <span
                        aria-hidden="true"
                        className="mb-3 block font-display text-5xl leading-none font-bold text-gold/30 select-none"
                    >
                        &ldquo;
                    </span>

                    {typeof item.rating === 'number' &&
                    item.rating >= 1 &&
                    item.rating <= 5 ? (
                        <div
                            className="mb-4 flex items-center gap-1"
                            aria-label={`Rated ${item.rating} out of 5`}
                        >
                            {Array.from({ length: 5 }).map((_, idx) => (
                                <Star
                                    key={idx}
                                    className={cn(
                                        'h-4 w-4',
                                        idx < item.rating!
                                            ? 'fill-gold text-gold'
                                            : 'text-white/20',
                                    )}
                                    aria-hidden="true"
                                />
                            ))}
                        </div>
                    ) : null}

                    <blockquote className="font-display text-base leading-relaxed font-medium text-ivory sm:text-lg">
                        &ldquo;{item.testimonial}&rdquo;
                    </blockquote>
                </div>

                <figcaption className="flex items-center gap-3.5 border-t border-white/10 pt-5">
                    {item.avatar ? (
                        <ResponsiveImage
                            media={item.avatar}
                            altOverride={item.author_name}
                            className="h-11 w-11 shrink-0 rounded-full border border-gold/35"
                            sizes="44px"
                        />
                    ) : null}
                    <div>
                        <div className="font-display text-sm font-semibold text-ivory">
                            {item.author_name}
                        </div>
                        {attribution ? (
                            <div className="mt-0.5 text-xs text-[#a9a398]">
                                {attribution}
                            </div>
                        ) : null}
                    </div>
                </figcaption>
            </figure>
        </Tilt3DCard>
    );
}
