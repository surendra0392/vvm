import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import type { PublicSectionDto } from '@/types/public';

export function ContactIntroduction({
    section,
}: {
    section?: PublicSectionDto | null;
}) {
    const isDark =
        section?.theme_variant === 'dark' ||
        section?.theme_variant === 'graphite';

    return (
        <PublicSection
            id={section?.section_key ?? 'contact-introduction'}
            theme={isDark ? 'dark' : 'light'}
            spacing="md"
            borderBottom
        >
            <ScrollReveal>
                <div className="max-w-3xl space-y-4">
                    <SectionHeading
                        eyebrow={section?.eyebrow ?? 'START A CONVERSATION'}
                        heading={section?.heading ?? 'Choose the Right Way to'}
                        highlightedPhrase={
                            section?.config?.highlighted_phrase ??
                            'Reach Our Team.'
                        }
                        description={
                            section?.description ??
                            'Select the enquiry type that best matches your requirement. Share only the details you are ready to discuss so our team can prepare for a focused, productive conversation.'
                        }
                        theme={isDark ? 'dark' : 'light'}
                    />
                    {section?.body_nodes?.length ? (
                        <RichTextRenderer
                            nodes={section.body_nodes}
                            theme="dark"
                        />
                    ) : null}
                </div>
            </ScrollReveal>
        </PublicSection>
    );
}
