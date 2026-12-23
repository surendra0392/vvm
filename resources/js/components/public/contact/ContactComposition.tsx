import { ContactFAQs } from '@/components/public/contact/ContactFAQs';
import { ContactHero } from '@/components/public/contact/ContactHero';
import { ContactInformation } from '@/components/public/contact/ContactInformation';
import { ContactIntroduction } from '@/components/public/contact/ContactIntroduction';
import { ContactProcess } from '@/components/public/contact/ContactProcess';
import { EnquiryForm } from '@/components/public/contact/EnquiryForm';
import { PublicSection } from '@/components/public/layout/public-section';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { CmsSectionRenderer } from '@/components/public/sections/cms-section-renderer';
import type { ContactPageData } from '@/types/contact';
import type { PublicSectionDto } from '@/types/public';

export function ContactComposition({
    data,
    fallbackEmail = 'info@visualvibemedia.in',
    headerOffset = true,
}: {
    data: ContactPageData;
    fallbackEmail?: string;
    headerOffset?: boolean;
}) {
    const sections = data.sections ?? [];
    const byKey = new Map<string, PublicSectionDto>();
    const byType = new Map<string, PublicSectionDto>();

    for (const section of sections) {
        if (section.section_key) {
            byKey.set(section.section_key, section);
        }
        if (section.section_type && !byType.has(section.section_type)) {
            byType.set(section.section_type, section);
        }
    }

    const heroSection = byKey.get('contact-hero') ?? byType.get('hero') ?? null;
    const introSection =
        byKey.get('contact-introduction') ?? byType.get('introduction') ?? null;
    const formSection =
        byKey.get('contact-enquiry-form') ?? byType.get('enquiry_form') ?? null;
    const infoSection =
        byKey.get('contact-information') ??
        byType.get('contact_information') ??
        null;
    const processSection =
        byKey.get('contact-process') ?? byType.get('working_process') ?? null;
    const faqsSection = byKey.get('contact-faqs') ?? byType.get('faqs') ?? null;

    const knownKeys = new Set(
        [
            heroSection?.section_key,
            introSection?.section_key,
            formSection?.section_key,
            infoSection?.section_key,
            processSection?.section_key,
            faqsSection?.section_key,
        ].filter((k): k is string => Boolean(k)),
    );

    const extraSections = sections.filter((s) => !knownKeys.has(s.section_key));

    return (
        <>
            <ContactHero
                section={heroSection}
                breadcrumbs={data.breadcrumbs}
                fallbackEmail={fallbackEmail}
                isPreview={Boolean(data.is_preview)}
                headerOffset={
                    headerOffset && data.is_published && data.has_hero
                }
            />

            <ContactIntroduction section={introSection} />

            <PublicSection
                id={formSection?.section_key ?? 'contact-enquiry-section'}
                theme="light"
                spacing="lg"
            >
                <SectionHeading
                    eyebrow={formSection?.eyebrow ?? 'SHARE YOUR REQUIREMENTS'}
                    heading={formSection?.heading ?? 'Send Us an'}
                    highlightedPhrase={
                        formSection?.config?.highlighted_phrase ?? 'Enquiry.'
                    }
                    description={
                        formSection?.description ??
                        'Choose a General, Project & Service, Film Promotion or Business Partnership enquiry below. Required fields adapt cleanly to your selection.'
                    }
                    theme="light"
                    className="mb-10"
                />

                <div className="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-start">
                    <div className="lg:col-span-8">
                        <EnquiryForm
                            services={data.services}
                            industries={data.industries}
                            context={data.context}
                            schema={data.form_schema}
                            privacy={data.privacy}
                            security={data.security}
                            fallbackEmail={fallbackEmail}
                            isPreview={Boolean(data.is_preview)}
                        />
                    </div>

                    <div className="lg:sticky lg:top-28 lg:col-span-4">
                        <ContactInformation section={infoSection} />
                    </div>
                </div>
            </PublicSection>

            <ContactProcess section={processSection} />

            <ContactFAQs section={faqsSection} faqs={data.faqs} />

            {extraSections.map((section) => (
                <CmsSectionRenderer
                    key={section.section_key}
                    section={section}
                />
            ))}
        </>
    );
}
