import { IndustriesIndexComposition } from '@/components/public/industries/IndustriesIndexComposition';
import PageHead from '@/components/public/page-head';
import type { IndustriesIndexData } from '@/types/catalog';
import type { Seo } from '@/types/seo';

export default function IndustriesIndex({
    industriesPage,
    seo,
}: {
    industriesPage: IndustriesIndexData;
    seo: Seo;
}) {
    return (
        <>
            <PageHead {...seo} jsonLd={industriesPage.json_ld} />
            <IndustriesIndexComposition
                data={industriesPage}
                headerOffset={Boolean(
                    industriesPage.is_published && industriesPage.has_hero,
                )}
            />
        </>
    );
}
