import { LogoShowcase } from '@/components/public/content/logo-showcase';
import { TestimonialCard } from '@/components/public/content/testimonial-card';
import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { ScrollReveal } from '@/components/public/motion/scroll-reveal';
import { SectionHeading } from '@/components/public/sections/section-heading';
import { cn } from '@/lib/utils';
import type {
    PublicLogoItem,
    PublicSectionDto,
    PublicSectionTheme,
    PublicTestimonialItem,
} from '@/types/public';

/**
 * Partnerships & Social Proof section.
 * Strictly renders ONLY when approved clients, partners, or testimonials exist.
 */
export function HomeSocialProof({
    section,
    clients,
    partners,
    testimonials,
    theme = 'light',
}: {
    section: PublicSectionDto;
    clients: PublicLogoItem[];
    partners: PublicLogoItem[];
    testimonials: PublicTestimonialItem[];
    theme?: PublicSectionTheme;
}) {
    const logos = [...clients, ...partners];
    if (logos.length === 0 && testimonials.length === 0) {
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
                    sectionNumber="10"
                    heading={section.heading ?? 'Collaborations'}
                    highlightedPhrase={section.config?.highlighted_phrase}
                    description={section.description}
                    theme={contentTheme}
                    className="mb-10"
                />
            </ScrollReveal>

            {logos.length > 0 ? (
                <ScrollReveal>
                    <LogoShowcase items={logos} theme={contentTheme} />
                </ScrollReveal>
            ) : null}

            {testimonials.length > 0 ? (
                <ScrollReveal
                    delay={0.05}
                    className={cn(
                        logos.length > 0 &&
                            (isLight
                                ? 'mt-12 border-t border-obsidian/10 pt-10'
                                : 'mt-12 border-t border-white/10 pt-10'),
                    )}
                >
                    <PublicGrid
                        variant={
                            testimonials.length <= 2 ? 'two-col' : 'three-col'
                        }
                    >
                        {testimonials.slice(0, 3).map((item) => (
                            <TestimonialCard
                                key={item.id}
                                item={item}
                                theme={contentTheme}
                            />
                        ))}
                    </PublicGrid>
                </ScrollReveal>
            ) : null}
        </PublicSection>
    );
}
