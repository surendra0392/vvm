import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { EnquirySuccess } from '@/components/public/contact/EnquirySuccess';
import PageHead from '@/components/public/page-head';
import { trackPublicEvent } from '@/lib/analytics-tracker';
import type { EnquiryReceipt } from '@/types/contact';
import type { PublicSiteData } from '@/types/public';
import type { Seo } from '@/types/seo';

export default function ContactThankYouPage({
    receipt,
    seo,
}: {
    receipt: EnquiryReceipt;
    seo: Seo;
}) {
    const { publicSite } = usePage<{ publicSite?: PublicSiteData }>().props;
    const fallbackEmail =
        publicSite?.contact?.email || 'info@visualvibemedia.in';

    useEffect(() => {
        trackPublicEvent(
            'enquiry_submission_success',
            {
                enquiry_type: receipt.enquiry_type,
            },
            publicSite?.analytics,
            publicSite?.consent?.version,
            `enq-success:${receipt.enquiry_reference}`,
        );
    }, [
        receipt.enquiry_reference,
        receipt.enquiry_type,
        publicSite?.analytics,
        publicSite?.consent?.version,
    ]);

    return (
        <>
            <PageHead {...seo} />
            <EnquirySuccess receipt={receipt} fallbackEmail={fallbackEmail} />
        </>
    );
}
