import PageHead from '@/components/public/page-head';
import { FilmPromotionsComposition } from '@/components/public/film-promotions/FilmPromotionsComposition';
import type { FilmPromotionsPageData } from '@/types/film-promotions';
import type { Seo } from '@/types/seo';

export default function FilmPromotionsPage({
    filmPromotions,
    seo,
}: {
    filmPromotions: FilmPromotionsPageData;
    seo: Seo;
}) {
    return (
        <>
            <PageHead {...seo} jsonLd={filmPromotions.json_ld} />
            <FilmPromotionsComposition data={filmPromotions} />
        </>
    );
}
