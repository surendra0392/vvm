import { PublicSection } from '@/components/public/layout/public-section';
import { CmsSectionRenderer } from '@/components/public/sections/cms-section-renderer';
import { SectionHeading } from '@/components/public/sections/section-heading';
import RichTextRenderer from '@/components/shared/rich-text-renderer';
import type { ProjectCaseStudyData } from '@/types/portfolio';

export function CaseStudyRenderer({
    caseStudy,
}: {
    caseStudy: ProjectCaseStudyData | null;
}) {
    if (!caseStudy) {
        return null;
    }

    const chapters = [
        {
            key: 'challenge',
            number: '01',
            eyebrow: 'CONTEXT & BRIEF',
            heading: 'The Challenge',
            nodes: caseStudy.challenge_nodes,
            theme: 'light' as const,
        },
        {
            key: 'objectives',
            number: '02',
            eyebrow: 'INTENT',
            heading: 'Project Objectives',
            nodes: caseStudy.objectives_nodes,
            theme: 'dark' as const,
        },
        {
            key: 'strategy',
            number: '03',
            eyebrow: 'DIRECTION',
            heading: 'The Strategy',
            nodes: caseStudy.strategy_nodes,
            theme: 'light' as const,
        },
        {
            key: 'execution',
            number: '04',
            eyebrow: 'PRODUCTION & ROLLOUT',
            heading: 'The Execution',
            nodes: caseStudy.execution_nodes,
            theme: 'graphite' as const,
        },
        {
            key: 'outcomes',
            number: '05',
            eyebrow: 'QUALITATIVE IMPACT',
            heading: 'Outcomes',
            nodes: caseStudy.outcomes_nodes,
            theme: 'light' as const,
        },
        {
            key: 'conclusion',
            number: '06',
            eyebrow: 'SUMMARY',
            heading: 'Closing Perspective',
            nodes: caseStudy.conclusion_nodes,
            theme: 'light' as const,
        },
    ].filter((chapter) => chapter.nodes.length > 0);

    const extraSections = caseStudy.sections.filter(
        (section) =>
            section.section_type !== 'deliverables' &&
            section.section_type !== 'video' &&
            section.section_type !== 'gallery',
    );

    if (chapters.length === 0 && extraSections.length === 0) {
        return null;
    }

    return (
        <>
            {chapters.map((chapter) => {
                const isLight = chapter.theme === 'light';
                return (
                    <PublicSection
                        key={chapter.key}
                        id={`case-study-${chapter.key}`}
                        theme={chapter.theme}
                        spacing="lg"
                        borderTop
                    >
                        <div className="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
                            <div className="lg:col-span-4">
                                <SectionHeading
                                    eyebrow={chapter.eyebrow}
                                    sectionNumber={chapter.number}
                                    heading={chapter.heading}
                                    theme={isLight ? 'light' : 'dark'}
                                />
                            </div>
                            <div className="lg:col-span-8">
                                <RichTextRenderer
                                    nodes={chapter.nodes}
                                    theme={isLight ? 'light' : 'dark'}
                                />
                            </div>
                        </div>
                    </PublicSection>
                );
            })}

            {extraSections.map((section) => (
                <CmsSectionRenderer
                    key={section.section_key}
                    section={section}
                />
            ))}
        </>
    );
}
