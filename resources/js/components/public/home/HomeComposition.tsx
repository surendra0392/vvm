import { Fragment } from 'react';
import { KineticMarquee } from '@/components/public/motion/kinetic-marquee';
import { CmsSectionRenderer } from '@/components/public/sections/cms-section-renderer';
import type { HomepageData } from '@/types/homepage';
import type { PublicSectionDto, PublicSectionTheme } from '@/types/public';
import { HomeBusinessVerticals } from './HomeBusinessVerticals';
import { HomeDifferentiators } from './HomeDifferentiators';
import { HomeFilmPromotions } from './HomeFilmPromotions';
import { HomeHero } from './HomeHero';
import { HomeIndustries } from './HomeIndustries';
import { HomeIntroduction } from './HomeIntroduction';
import { HomeProcess } from './HomeProcess';
import { HomeProjectEnquiry } from './HomeProjectEnquiry';
import { HomeSelectedWork } from './HomeSelectedWork';
import { HomeServices } from './HomeServices';
import { HomeSocialProof } from './HomeSocialProof';

const APPROVED_THEMES: Record<string, PublicSectionTheme> = {
    dark: 'dark',
    light: 'light',
    graphite: 'graphite',
    champagne: 'champagne',
    media: 'media',
    default: 'dark',
};

function resolveSectionTheme(
    section: PublicSectionDto,
    fallback: PublicSectionTheme,
): PublicSectionTheme {
    const configured = section.config?.surface_theme;
    if (configured && APPROVED_THEMES[configured]) {
        return APPROVED_THEMES[configured];
    }
    const raw = section.theme_variant?.toLowerCase();
    if (raw && raw !== 'default' && APPROVED_THEMES[raw]) {
        return APPROVED_THEMES[raw];
    }
    return fallback;
}

export function HomeComposition({
    homepage,
    fallbackEmail = 'info@visualvibemedia.in',
    headerOffset = true,
}: {
    homepage: HomepageData;
    fallbackEmail?: string;
    headerOffset?: boolean;
}) {
    const { sections, collections } = homepage;
    const socialLogos = [...collections.clients, ...collections.partners];

    const marqueeItems =
        collections.services.length > 0
            ? collections.services.map((svc) => svc.name)
            : [
                  'Digital Marketing',
                  'Film Promotions',
                  'Video Production',
                  'Creative Branding',
                  'Performance Marketing',
                  'Public Relations',
              ];

    return (
        <>
            {sections.map((section) => {
                switch (section.section_type) {
                    case 'hero':
                        return (
                            <Fragment key={section.section_key}>
                                <HomeHero
                                    section={section}
                                    headerOffset={headerOffset}
                                />
                                <KineticMarquee items={marqueeItems} />
                            </Fragment>
                        );

                    case 'introduction':
                        return (
                            <HomeIntroduction
                                key={section.section_key}
                                section={section}
                                theme={resolveSectionTheme(section, 'light')}
                            />
                        );

                    case 'business_verticals':
                        return (
                            <HomeBusinessVerticals
                                key={section.section_key}
                                section={section}
                                services={collections.services}
                                theme={resolveSectionTheme(section, 'graphite')}
                            />
                        );

                    case 'services_grid':
                        return (
                            <HomeServices
                                key={section.section_key}
                                section={section}
                                services={collections.services}
                                theme={resolveSectionTheme(section, 'light')}
                            />
                        );

                    case 'portfolio_showcase':
                    case 'featured_projects':
                        return (
                            <HomeSelectedWork
                                key={section.section_key}
                                section={section}
                                projects={collections.portfolio}
                                theme={resolveSectionTheme(section, 'dark')}
                            />
                        );

                    case 'film_promotion_lifecycle':
                        return (
                            <HomeFilmPromotions
                                key={section.section_key}
                                section={section}
                                filmCampaigns={collections.film_campaigns}
                                theme={resolveSectionTheme(section, 'media')}
                            />
                        );

                    case 'industries_grid':
                        return (
                            <HomeIndustries
                                key={section.section_key}
                                section={section}
                                industries={collections.industries}
                                theme={resolveSectionTheme(section, 'light')}
                            />
                        );

                    case 'working_process':
                        return (
                            <HomeProcess
                                key={section.section_key}
                                section={section}
                                theme={resolveSectionTheme(section, 'graphite')}
                            />
                        );

                    case 'why_choose_us':
                        return (
                            <HomeDifferentiators
                                key={section.section_key}
                                section={section}
                                theme={resolveSectionTheme(section, 'light')}
                            />
                        );

                    case 'client_logos':
                    case 'testimonials':
                        return (
                            <HomeSocialProof
                                key={section.section_key}
                                section={section}
                                clients={collections.clients}
                                partners={collections.partners}
                                testimonials={collections.testimonials}
                                theme={resolveSectionTheme(section, 'light')}
                            />
                        );

                    case 'cta':
                        return (
                            <HomeProjectEnquiry
                                key={section.section_key}
                                section={section}
                                theme={resolveSectionTheme(
                                    section,
                                    'champagne',
                                )}
                                fallbackEmail={fallbackEmail}
                            />
                        );

                    default:
                        return (
                            <CmsSectionRenderer
                                key={section.section_key}
                                section={section}
                                context={{
                                    services: collections.services,
                                    industries: collections.industries,
                                    portfolio: collections.portfolio,
                                    filmCampaigns: collections.film_campaigns,
                                    testimonials: collections.testimonials,
                                    logos: socialLogos,
                                }}
                            />
                        );
                }
            })}
        </>
    );
}
