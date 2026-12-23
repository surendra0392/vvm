import { usePage } from '@inertiajs/react';
import { ContactComposition } from '@/components/public/contact/ContactComposition';
import PageHead from '@/components/public/page-head';
import type { ContactPageData } from '@/types/contact';
import type { PublicSiteData } from '@/types/public';
import type { Seo } from '@/types/seo';

export default function ContactPage({
    contactPage,
    seo,
}: {
    contactPage: ContactPageData;
    seo: Seo;
}) {
    const { publicSite } = usePage<{ publicSite?: PublicSiteData }>().props;
    const fallbackEmail =
        publicSite?.contact?.email || 'info@visualvibemedia.in';

    return (
        <>
            <PageHead {...seo} jsonLd={contactPage.json_ld} />
            <ContactComposition
                data={contactPage}
                fallbackEmail={fallbackEmail}
            />
        </>
    );
}
