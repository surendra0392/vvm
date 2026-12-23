import {
    LegalPageComposition,
    type LegalPageData,
} from '@/components/public/legal/LegalPageComposition';
import PageHead from '@/components/public/page-head';

export default function LegalShowPage({ legal }: { legal: LegalPageData }) {
    return (
        <>
            <PageHead {...legal.seo} jsonLd={legal.json_ld} />
            <LegalPageComposition data={legal} />
        </>
    );
}
