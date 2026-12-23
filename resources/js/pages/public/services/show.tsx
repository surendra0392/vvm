import PageHead from '@/components/public/page-head';
import { ServiceDetailComposition } from '@/components/public/services/ServiceDetailComposition';
import type { ServiceDetailData } from '@/types/catalog';
import type { Seo } from '@/types/seo';

export default function ServiceShow({
    serviceDetail,
    seo,
}: {
    serviceDetail: ServiceDetailData;
    seo: Seo;
}) {
    return (
        <>
            <PageHead {...seo} jsonLd={serviceDetail.json_ld} />
            <ServiceDetailComposition detail={serviceDetail} headerOffset />
        </>
    );
}
