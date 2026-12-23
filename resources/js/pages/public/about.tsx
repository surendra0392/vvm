import { AboutComposition } from '@/components/public/about/AboutComposition';
import PageHead from '@/components/public/page-head';
import type { AboutPageData } from '@/types/catalog';
import type { Seo } from '@/types/seo';

export default function About({
    about,
    seo,
}: {
    about: AboutPageData;
    seo: Seo;
}) {
    return (
        <>
            <PageHead {...seo} jsonLd={about.json_ld} />
            <AboutComposition
                about={about}
                headerOffset={Boolean(about.is_published && about.has_hero)}
            />
        </>
    );
}
