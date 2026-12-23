import PageHead from '@/components/public/page-head';
import { PortfolioProjectDetailComposition } from '@/components/public/portfolio/PortfolioProjectDetailComposition';
import type { PortfolioProjectDetailData } from '@/types/portfolio';
import type { Seo } from '@/types/seo';

export default function PortfolioShow({
    projectDetail,
    seo,
}: {
    projectDetail: PortfolioProjectDetailData;
    seo: Seo;
}) {
    return (
        <>
            <PageHead {...seo} jsonLd={projectDetail.json_ld} />
            <PortfolioProjectDetailComposition detail={projectDetail} />
        </>
    );
}
