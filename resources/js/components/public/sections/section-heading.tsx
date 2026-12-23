import type { ReactNode } from 'react';
import {
    EyebrowLabel,
    LeadText,
    SectionHeadingText,
} from '@/components/public/typography/typography';
import { cn } from '@/lib/utils';

export type SectionHeadingProps = {
    eyebrow?: string | null;
    sectionNumber?: string | null;
    heading: string;
    highlightedPhrase?: string | null;
    description?: string | null;
    align?: 'left' | 'center' | 'split';
    theme?: 'dark' | 'light';
    headingTag?: 'h1' | 'h2' | 'h3';
    actionSlot?: ReactNode;
    headingId?: string;
    className?: string;
};

export function SectionHeading({
    eyebrow,
    sectionNumber,
    heading,
    highlightedPhrase,
    description,
    align = 'left',
    theme = 'dark',
    headingTag = 'h2',
    actionSlot,
    headingId,
    className,
}: SectionHeadingProps) {
    // Unified Dark Gallery: high-contrast Warm Ivory + Champagne Gold foil accents
    void theme;

    const watermark = sectionNumber ? (
        <span
            aria-hidden="true"
            className="vvm-text-stroke-subtle pointer-events-none absolute -top-12 right-0 font-display text-[clamp(3.6rem,6.5vw,5.75rem)] leading-none font-black select-none sm:-top-16 lg:right-auto lg:-left-3"
        >
            {sectionNumber}
        </span>
    ) : null;

    if (align === 'split') {
        return (
            <div
                className={cn(
                    'relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between',
                    className,
                )}
            >
                <div className="relative max-w-3xl">
                    {watermark}
                    {eyebrow ? (
                        <EyebrowLabel
                            index={sectionNumber ?? undefined}
                            tone="dark"
                            className="relative z-10 mb-5"
                        >
                            {eyebrow}
                        </EyebrowLabel>
                    ) : null}
                    <SectionHeadingText
                        as={headingTag}
                        className="relative z-10 text-ivory"
                    >
                        <span id={headingId}>{heading}</span>
                        {highlightedPhrase ? (
                            <>
                                {' '}
                                <span className="vvm-text-gold-foil italic">
                                    {highlightedPhrase}
                                </span>
                            </>
                        ) : null}
                    </SectionHeadingText>
                    {description ? (
                        <LeadText className="relative z-10 mt-5 text-[#c8c2b7]">
                            {description}
                        </LeadText>
                    ) : null}
                </div>
                {actionSlot ? (
                    <div className="relative z-10 shrink-0">{actionSlot}</div>
                ) : null}
            </div>
        );
    }

    return (
        <div
            className={cn(
                'relative max-w-3xl',
                align === 'center' && 'mx-auto text-center',
                className,
            )}
        >
            {align !== 'center' ? watermark : null}
            {eyebrow ? (
                <EyebrowLabel
                    index={sectionNumber ?? undefined}
                    tone="dark"
                    className={cn(
                        'relative z-10 mb-5',
                        align === 'center' && 'justify-center',
                    )}
                >
                    {eyebrow}
                </EyebrowLabel>
            ) : null}

            <SectionHeadingText
                as={headingTag}
                className="relative z-10 text-ivory"
            >
                <span id={headingId}>{heading}</span>
                {highlightedPhrase ? (
                    <>
                        {' '}
                        <span className="vvm-text-gold-foil italic">
                            {highlightedPhrase}
                        </span>
                    </>
                ) : null}
            </SectionHeadingText>

            {description ? (
                <LeadText
                    className={cn(
                        'relative z-10 mt-5 text-[#c8c2b7]',
                        align === 'center' && 'mx-auto',
                    )}
                >
                    {description}
                </LeadText>
            ) : null}

            {actionSlot ? (
                <div
                    className={cn(
                        'relative z-10 mt-7',
                        align === 'center' && 'flex justify-center',
                    )}
                >
                    {actionSlot}
                </div>
            ) : null}
        </div>
    );
}
