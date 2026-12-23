import { PublicGrid } from '@/components/public/layout/public-grid';
import { PublicSection } from '@/components/public/layout/public-section';
import { ResponsiveImage } from '@/components/public/media/responsive-image';
import { SectionHeading } from '@/components/public/sections/section-heading';
import {
    BodyText,
    CardHeading,
    EyebrowLabel,
} from '@/components/public/typography/typography';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import { PublicIcon } from '@/lib/public/icons';
import type { ProjectDeliverableItem } from '@/types/portfolio';

export function ProjectDeliverables({
    deliverables,
}: {
    deliverables: ProjectDeliverableItem[];
}) {
    if (deliverables.length === 0) {
        return null;
    }

    return (
        <PublicSection
            id="project-deliverables"
            theme="dark"
            spacing="lg"
            borderTop
        >
            <SectionHeading
                eyebrow="OUTPUTS & ASSETS"
                heading="Project Deliverables"
                description="Approved creative and campaign outputs coordinated across project stages."
                theme="dark"
                className="mb-12"
            />

            <PublicGrid
                variant={deliverables.length >= 3 ? 'three-col' : 'two-col'}
            >
                {deliverables.map((item, idx) => (
                    <article
                        key={`${item.title}-${idx}`}
                        className="flex h-full flex-col justify-between gap-4 rounded-md border border-white/12 bg-[#141414] p-6"
                    >
                        <div className="space-y-3">
                            <div className="flex items-center justify-between gap-3">
                                {item.category ? (
                                    <EyebrowLabel tone="dark">
                                        {item.category}
                                    </EyebrowLabel>
                                ) : (
                                    <EyebrowLabel tone="dark">
                                        {String(idx + 1).padStart(2, '0')}
                                    </EyebrowLabel>
                                )}
                                {item.icon_key ? (
                                    <span
                                        aria-hidden="true"
                                        className="inline-flex h-8 w-8 items-center justify-center rounded-sm border border-gold/30 text-gold"
                                    >
                                        <PublicIcon
                                            name={item.icon_key}
                                            className="h-4 w-4"
                                        />
                                    </span>
                                ) : null}
                            </div>

                            <CardHeading className="text-ivory">
                                {item.title}
                            </CardHeading>

                            {item.description ? (
                                <BodyText className="text-silver">
                                    {item.description}
                                </BodyText>
                            ) : null}

                            {item.body_nodes.length > 0 ? (
                                <RichTextRenderer
                                    nodes={item.body_nodes}
                                    theme="dark"
                                />
                            ) : null}
                        </div>

                        {item.media ? (
                            <div className="overflow-hidden rounded-sm border border-white/10 bg-obsidian">
                                <ResponsiveImage
                                    media={item.media}
                                    altOverride={item.title}
                                    fallbackLabel={item.title}
                                    className="aspect-[16/10] w-full"
                                />
                            </div>
                        ) : null}
                    </article>
                ))}
            </PublicGrid>
        </PublicSection>
    );
}
