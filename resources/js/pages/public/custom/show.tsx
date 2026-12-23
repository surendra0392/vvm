import {
    LegalPageComposition,
    type LegalPageData,
} from '@/components/public/legal/LegalPageComposition';
import PageHead from '@/components/public/page-head';

export default function CustomShowPage({
    customPage,
}: {
    customPage: LegalPageData;
}) {
    return (
        <>
            <PageHead {...customPage.seo} jsonLd={customPage.json_ld} />
            <LegalPageComposition data={customPage} />
        </>
    );
}
