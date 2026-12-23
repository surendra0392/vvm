import { IndustryDetailComposition } from '@/components/public/industries/IndustryDetailComposition';
import PageHead from '@/components/public/page-head';
import type { IndustryDetailData } from '@/types/catalog';
import type { Seo } from '@/types/seo';

export default function IndustryShow({
    industryDetail,
    seo,
}: {
    industryDetail: IndustryDetailData;
    seo: Seo;
}) {
    return (
        <>
            <PageHead {...seo} jsonLd={industryDetail.json_ld} />
            <IndustryDetailComposition detail={industryDetail} headerOffset />
        </>
    );
}
