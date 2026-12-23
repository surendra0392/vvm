import { usePage } from '@inertiajs/react';
import { PublicButton } from '@/components/public/buttons/public-button';
import { HomeComposition } from '@/components/public/home/HomeComposition';
import { PublicSection } from '@/components/public/layout/public-section';
import PageHead from '@/components/public/page-head';
import {
    DisplayHeading,
    EyebrowLabel,
    LeadText,
} from '@/components/public/typography/typography';
import type { HomePageProps } from '@/types/homepage';
import type { PublicPageProps } from '@/types/public';

/**
 * Authoritative public homepage (`GET /`).
 *
 * Strictly isolates published content:
 * - Renders the full modular 11-section composition ONLY when the Homepage CMS page is published.
 * - Falls back cleanly to the minimal approved launch state while Home remains an unpublished draft.
 */
export default function Home({ tagline, email, seo, homepage }: HomePageProps) {
    const page = usePage<PublicPageProps>();
    const showcaseAvailable = Boolean(
        page.props.publicSite?.showcase_available,
    );

    if (homepage?.is_published && homepage.sections.length > 0) {
        return (
            <>
                <PageHead {...seo} jsonLd={homepage.json_ld} />
                <HomeComposition
                    homepage={homepage}
                    fallbackEmail={email}
                    headerOffset
                />
            </>
        );
    }

    return (
        <>
            <PageHead {...seo} jsonLd={homepage?.json_ld} />
            <PublicSection
                theme="dark"
                texture="obsidian-matte"
                spacing="lg"
                container="wide"
                className="flex min-h-[min(78svh,44rem)] items-center"
            >
                <div className="max-w-3xl">
                    <EyebrowLabel tone="dark" className="mb-6">
                        {seo.title}
                    </EyebrowLabel>

                    <DisplayHeading as="h1" className="text-ivory">
                        {tagline}
                    </DisplayHeading>

                    <LeadText className="mt-6 text-[#d8d3c8]">
                        {seo.description}
                    </LeadText>

                    <div className="mt-9 flex flex-wrap items-center gap-4">
                        <PublicButton
                            href={`mailto:${email}`}
                            variant="primary"
                            size="lg"
                            showArrow
                        >
                            Email Visual Vibe Media
                        </PublicButton>

                        {showcaseAvailable ? (
                            <PublicButton
                                href="/dev/design-system"
                                variant="outline"
                                size="lg"
                                showArrow
                            >
                                Design System Showcase
                            </PublicButton>
                        ) : null}
                    </div>
                </div>
            </PublicSection>
        </>
    );
}
