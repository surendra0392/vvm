import { ProcessSteps } from '@/components/public/content/process-steps';
import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import type {
    PublicProcessStep,
    PublicSectionDto,
    PublicSectionTheme,
} from '@/types/public';

export function HomeProcess({
    section,
    theme = 'graphite',
}: {
    section: PublicSectionDto;
    theme?: PublicSectionTheme;
}) {
    const steps: PublicProcessStep[] = (section.items ?? [])
        .filter((item) => Boolean(item.title))
        .map((item, idx) => ({
            step: item.subtitle ?? String(idx + 1).padStart(2, '0'),
            title: item.title ?? '',
            description: item.description ?? '',
            icon_key: item.icon_key,
        }));

    if (steps.length === 0) {
        return null;
    }

    const isLight = theme === 'light' || theme === 'champagne';
    const contentTheme = isLight ? 'light' : 'dark';

    return (
        <PublicSection
            id={section.section_key}
            theme={theme}
            spacing="lg"
            borderTop
        >
            <ScrollReveal>
                <SectionHeading
                    eyebrow={section.eyebrow}
                    sectionNumber="08"
                    heading={section.heading ?? 'From Clarity'}
                    highlightedPhrase={section.config?.highlighted_phrase}
                    description={section.description}
                    theme={contentTheme}
                    className="mb-14"
                />
            </ScrollReveal>

            <ScrollReveal delay={0.06}>
                <ProcessSteps steps={steps} theme={contentTheme} />
            </ScrollReveal>
        </PublicSection>
    );
}
