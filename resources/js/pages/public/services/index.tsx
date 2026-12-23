import PageHead from '@/components/public/page-head';
import { ServicesIndexComposition } from '@/components/public/services/ServicesIndexComposition';
import type { ServicesIndexData } from '@/types/catalog';
import type { Seo } from '@/types/seo';

export default function ServicesIndex({
    servicesPage,
    seo,
}: {
    servicesPage: ServicesIndexData;
    seo: Seo;
}) {
    return (
        <>
            <PageHead {...seo} jsonLd={servicesPage.json_ld} />
            <ServicesIndexComposition
                data={servicesPage}
                headerOffset={Boolean(
                    servicesPage.is_published && servicesPage.has_hero,
                )}
            />
        </>
    );
}
