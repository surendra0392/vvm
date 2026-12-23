import { FaqAccordion } from '@/components/public/content/faq-accordion';
import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import type { PublicFaqItem, PublicSectionDto } from '@/types/public';

export function ContactFAQs({
    section,
    faqs,
}: {
    section?: PublicSectionDto | null;
    faqs: PublicFaqItem[];
}) {
    if (faqs.length === 0) {
        return null;
    }

    return (
        <PublicSection
            id={section?.section_key ?? 'contact-faqs'}
            theme="light"
            spacing="lg"
            borderBottom
        >
            <ScrollReveal>
                <SectionHeading
                    eyebrow={section?.eyebrow ?? 'ENQUIRY GUIDANCE'}
                    heading={section?.heading ?? 'Frequently Asked'}
                    highlightedPhrase={
                        section?.config?.highlighted_phrase ?? 'Questions.'
                    }
                    description={section?.description}
                    theme="light"
                    className="mb-10"
                />
            </ScrollReveal>

            <FaqAccordion items={faqs} theme="dark" defaultOpenIndex={0} />
        </PublicSection>
    );
}
