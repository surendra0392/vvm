import PageHead from '@/components/public/page-head';
import { PortfolioIndexComposition } from '@/components/public/portfolio/PortfolioIndexComposition';
import type { PortfolioIndexData } from '@/types/portfolio';
import type { Seo } from '@/types/seo';

export default function PortfolioIndex({
    portfolioIndex,
    seo,
}: {
    portfolioIndex: PortfolioIndexData;
    seo: Seo;
}) {
    return (
        <>
            <PageHead {...seo} jsonLd={portfolioIndex.json_ld} />
            <PortfolioIndexComposition data={portfolioIndex} />
        </>
    );
}
