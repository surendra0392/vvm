import { StatisticsBand } from '@/components/public/content/statistics-band';
import { PublicSection } from '@/components/public/layout/public-section';
import { SectionHeading } from '@/components/public/sections/section-heading';
import type { VerifiedProjectMetric } from '@/types/portfolio';

export function ProjectResults({
    metrics,
}: {
    metrics: VerifiedProjectMetric[];
}) {
    if (metrics.length === 0) {
        return null;
    }

    const statItems = metrics
        .filter((m) => m.display_value !== null && m.display_value !== '')
        .map((m) => ({
            label: m.label,
            value: String(m.display_value),
            unit: m.unit ?? undefined,
            description: m.measurement_period
                ? `Measured period: ${m.measurement_period}`
                : undefined,
        }));

    if (statItems.length === 0) {
        return null;
    }

    return (
        <PublicSection id="project-results" theme="dark" spacing="lg" borderTop>
            <SectionHeading
                eyebrow="VERIFIED RESULTS"
                heading="Measured Outcomes"
                description="Metrics audited and approved specifically for public disclosure."
                theme="dark"
                className="mb-10"
            />

            <StatisticsBand items={statItems} theme="dark" />
        </PublicSection>
    );
}
