import { FaqAccordion } from '@/components/public/content/faq-accordion';
import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import type { PublicFaqItem, PublicSectionDto } from '@/types/public';

export function FilmPromotionFAQs({
    section,
    faqs,
}: {
    section: PublicSectionDto;
    faqs: PublicFaqItem[];
}) {
    if (faqs.length === 0) {
        return null;
    }

    return (
        <PublicSection
            id={section.section_key}
            theme="light"
            spacing="lg"
            borderTop
        >
            <ScrollReveal>
                <div className="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-14">
                    <div className="lg:col-span-5">
                        <SectionHeading
                            eyebrow={section.eyebrow ?? 'FILM PROMOTION FAQS'}
                            sectionNumber="11"
                            heading={section.heading ?? 'Questions Around'}
                            highlightedPhrase={
                                section.config?.highlighted_phrase ??
                                'Film Campaigns.'
                            }
                            description={section.description}
                            theme="light"
                        />
                    </div>
                    <div className="lg:col-span-7">
                        <FaqAccordion items={faqs} theme="light" />
                    </div>
                </div>
            </ScrollReveal>
        </PublicSection>
    );
}
