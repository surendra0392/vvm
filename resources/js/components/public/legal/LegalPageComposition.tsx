import { PublicButton } from '@/components/public/buttons/public-button';
import { PublicContainer } from '@/components/public/layout/container';
import { PublicSection } from '@/components/public/layout/public-section';
import { Breadcrumbs } from '@/components/public/navigation/breadcrumbs';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import type { RichTextNode } from '@/types/admin';
import type { PublicBreadcrumbItem } from '@/types/public';
import type { Seo } from '@/types/seo';

export type LegalPageData = {
    is_preview?: boolean;
    page: {
        id: number;
        title: string;
        slug: string;
        page_type: string;
        excerpt: string | null;
        published_at: string | null;
        revision_number?: number | null;
    };
    breadcrumbs: PublicBreadcrumbItem[];
    toc: Array<{ id: string; label: string }>;
    sections: Array<{
        section_key: string;
        section_type: string;
        eyebrow?: string | null;
        heading?: string | null;
        subheading?: string | null;
        description?: string | null;
        body_nodes?: RichTextNode[];
    }>;
    contact_email: string;
    contact_cta: {
        label: string;
        href: string;
        available: boolean;
    };
    seo: Seo;
    json_ld: Array<Record<string, unknown>>;
};

export function LegalPageComposition({
    data,
    headerOffset = true,
}: {
    data: LegalPageData;
    headerOffset?: boolean;
}) {
    const publishedDate = data.page.published_at
        ? new Date(data.page.published_at).toLocaleDateString('en-IN', {
              day: 'numeric',
              month: 'long',
              year: 'numeric',
              timeZone: 'Asia/Kolkata',
          })
        : null;

    return (
        <article>
            <PublicSection
                theme="dark"
                spacing="md"
                className={headerOffset ? 'pt-28 lg:pt-36' : 'pt-12 lg:pt-16'}
            >
                <PublicContainer variant="narrow">
                    <Breadcrumbs items={data.breadcrumbs} tone="dark" />

                    <p className="mt-6 font-display text-[11px] font-semibold tracking-[0.25em] text-gold uppercase">
                        {data.page.page_type === 'legal'
                            ? 'Legal & Governance'
                            : 'Editorial Page'}
                    </p>
                    <h1 className="mt-3 font-display text-3xl font-semibold tracking-tight text-ivory sm:text-4xl lg:text-5xl">
                        {data.page.title}
                    </h1>

                    {data.page.excerpt ? (
                        <p className="mt-4 text-base leading-relaxed text-silver">
                            {data.page.excerpt}
                        </p>
                    ) : null}

                    <div className="mt-6 flex flex-wrap items-center gap-4 border-t border-white/10 pt-4 text-xs text-silver">
                        {publishedDate ? (
                            <span>
                                Effective / Published:{' '}
                                <strong className="font-medium text-ivory">
                                    {publishedDate}
                                </strong>
                            </span>
                        ) : (
                            <span className="text-gold">
                                Preview draft notice — pending final approval
                            </span>
                        )}
                        {data.page.revision_number ? (
                            <span>Revision v{data.page.revision_number}</span>
                        ) : null}
                    </div>
                </PublicContainer>
            </PublicSection>

            <PublicSection theme="light" spacing="md">
                <PublicContainer variant="narrow" className="space-y-10">
                    {data.toc.length > 1 ? (
                        <nav
                            aria-label="Document contents"
                            className="border border-gold/25 bg-[#12110f] p-5 sm:p-6"
                        >
                            <p className="font-display text-xs font-semibold tracking-[0.18em] text-gold uppercase">
                                Contents
                            </p>
                            <ol className="mt-3 grid gap-2 sm:grid-cols-2">
                                {data.toc.map((entry) => (
                                    <li key={entry.id}>
                                        <a
                                            href={`#${entry.id}`}
                                            className="vvm-link-underline text-sm text-[#c8c2b7] transition-colors hover:text-gold"
                                        >
                                            {entry.label}
                                        </a>
                                    </li>
                                ))}
                            </ol>
                        </nav>
                    ) : null}

                    {data.sections.map((section, idx) => {
                        const anchor =
                            section.section_key || `section-${idx + 1}`;

                        return (
                            <section
                                key={anchor}
                                id={anchor}
                                className="scroll-mt-28 space-y-3 border-b border-white/10 pb-8 last:border-b-0"
                            >
                                {section.eyebrow ? (
                                    <p className="font-display text-[11px] font-semibold tracking-[0.2em] text-gold uppercase">
                                        {section.eyebrow}
                                    </p>
                                ) : null}
                                {section.heading ? (
                                    <h2 className="font-display text-xl font-semibold text-ivory sm:text-2xl">
                                        {section.heading}
                                    </h2>
                                ) : null}
                                {section.description ? (
                                    <p className="text-sm leading-relaxed text-[#c8c2b7]">
                                        {section.description}
                                    </p>
                                ) : null}
                                {section.body_nodes &&
                                section.body_nodes.length > 0 ? (
                                    <RichTextRenderer
                                        nodes={section.body_nodes}
                                        theme="dark"
                                    />
                                ) : null}
                            </section>
                        );
                    })}

                    <div className="border border-gold/28 bg-[#14120d] p-6 sm:p-8">
                        <h2 className="font-display text-lg font-semibold text-ivory">
                            Questions About This Document
                        </h2>
                        <p className="mt-2 text-sm leading-relaxed text-[#c8c2b7]">
                            For questions or data requests regarding Visual Vibe
                            Media, email{' '}
                            <a
                                href={`mailto:${data.contact_email}`}
                                className="font-medium text-gold underline underline-offset-4 hover:text-champagne"
                            >
                                {data.contact_email}
                            </a>
                            .
                        </p>
                        <div className="mt-5">
                            <PublicButton
                                href={data.contact_cta.href}
                                available={data.contact_cta.available}
                                variant="primary"
                                size="md"
                                showArrow
                            >
                                {data.contact_cta.label}
                            </PublicButton>
                        </div>
                    </div>
                </PublicContainer>
            </PublicSection>
        </article>
    );
}
