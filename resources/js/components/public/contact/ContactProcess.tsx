import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import type { PublicSectionDto } from '@/types/public';

const DEFAULT_STEPS = [
    {
        subtitle: 'Step 01',
        title: 'Share Your Requirements',
        description:
            'Submit your enquiry details, objectives, industry or film campaign stage through the form.',
    },
    {
        subtitle: 'Step 02',
        title: 'Our Team Reviews Your Enquiry',
        description:
            'The relevant creative, digital, or film promotions lead reviews your brief and background context.',
    },
    {
        subtitle: 'Step 03',
        title: 'Discuss Your Project',
        description:
            'We connect using your preferred contact method to understand scope, timelines and creative priorities.',
    },
    {
        subtitle: 'Step 04',
        title: 'Define the Next Steps',
        description:
            'Together we shape the recommended deliverables, roadmap and commercial proposal for your team.',
    },
];

export function ContactProcess({
    section,
}: {
    section?: PublicSectionDto | null;
}) {
    const items =
        section?.items && section.items.length > 0
            ? section.items
            : DEFAULT_STEPS;

    return (
        <PublicSection
            id={section?.section_key ?? 'contact-process'}
            theme="graphite"
            spacing="lg"
            borderTop
            borderBottom
        >
            <ScrollReveal>
                <SectionHeading
                    eyebrow={section?.eyebrow ?? 'WHAT HAPPENS NEXT'}
                    heading={section?.heading ?? 'How We Review'}
                    highlightedPhrase={
                        section?.config?.highlighted_phrase ?? 'Your Enquiry.'
                    }
                    description={
                        section?.description ??
                        'Every enquiry is logged securely in our internal team workspace so the relevant strategists and producers can review your objectives before connecting.'
                    }
                    theme="dark"
                    className="mb-10"
                />
            </ScrollReveal>

            <PublicGrid variant="four-col">
                {items.map((step, idx) => (
                    <ScrollReveal key={step.title ?? idx} delay={idx * 0.05}>
                        <div className="vvm-spotlight-card h-full border border-white/12 bg-[#0d0c0a]/85 p-6 transition-colors duration-300 hover:border-gold/50">
                            <p className="font-display text-xs font-semibold tracking-[0.2em] text-gold uppercase">
                                {step.subtitle ?? `Step 0${idx + 1}`}
                            </p>
                            <h3 className="mt-3 font-display text-lg font-semibold text-ivory">
                                {step.title}
                            </h3>
                            {step.description ? (
                                <p className="mt-2.5 text-sm leading-relaxed text-[#d8d3c8]">
                                    {step.description}
                                </p>
                            ) : null}
                        </div>
                    </ScrollReveal>
                ))}
            </PublicGrid>
        </PublicSection>
    );
}
