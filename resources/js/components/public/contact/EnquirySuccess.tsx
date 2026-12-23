import { Check, CheckCircle2, Copy, Mail } from 'lucide-react';
import { useState } from 'react';
import { PublicButton } from '@/components/public/buttons/public-button';
import { PublicSection } from '@/components/public/layout/public-section';
import {
    EyebrowLabel,
    PageHeading,
} from '@/components/public/typography/typography';
import type { EnquiryReceipt } from '@/types/contact';

const ENQUIRY_TYPE_LABELS: Record<string, string> = {
    general: 'General Enquiry',
    service: 'Project / Service Enquiry',
    film_promotion: 'Film Promotion Enquiry',
    business_partnership: 'Business / Partnership Enquiry',
};

export function EnquirySuccess({
    receipt,
    fallbackEmail = 'info@visualvibemedia.in',
}: {
    receipt: EnquiryReceipt;
    fallbackEmail?: string;
}) {
    const [copied, setCopied] = useState(false);

    const copyReference = async () => {
        try {
            await navigator.clipboard.writeText(receipt.enquiry_reference);
            setCopied(true);
            setTimeout(() => setCopied(false), 3000);
        } catch {
            setCopied(false);
        }
    };

    const typeLabel =
        ENQUIRY_TYPE_LABELS[receipt.enquiry_type] ?? 'Website Enquiry';

    return (
        <PublicSection theme="light" spacing="lg" className="pt-28 sm:pt-36">
            <div className="mx-auto max-w-2xl border border-gold/25 bg-[#12110f] p-8 shadow-[0_24px_70px_rgba(0,0,0,0.6)] sm:p-10">
                <div className="flex items-center gap-3">
                    <span className="inline-flex h-11 w-11 items-center justify-center rounded-full border border-[#86efac]/40 bg-[#14532d]/30 text-[#86efac]">
                        <CheckCircle2 className="h-6 w-6" aria-hidden="true" />
                    </span>
                    <div>
                        <EyebrowLabel tone="dark">
                            {typeLabel} Confirmed
                        </EyebrowLabel>
                    </div>
                </div>

                <PageHeading className="mt-5 text-ivory">
                    Thank You for Reaching Out.
                </PageHeading>
                <p className="mt-4 text-base leading-relaxed text-[#c8c2b7]">
                    Your enquiry has been received successfully. Our team will
                    review your requirements and contact you using your
                    preferred contact details.
                </p>

                <div className="mt-8 border border-gold/45 bg-[#0c0b09] p-6">
                    <p className="font-display text-xs font-semibold tracking-[0.2em] text-gold uppercase">
                        ENQUIRY REFERENCE
                    </p>
                    <div className="mt-2 flex flex-wrap items-center justify-between gap-4">
                        <p className="font-display text-2xl font-bold tracking-wide text-ivory sm:text-3xl">
                            {receipt.enquiry_reference}
                        </p>
                        <button
                            type="button"
                            onClick={copyReference}
                            className="inline-flex min-h-9 items-center gap-1.5 rounded-[2px] border border-gold/40 bg-[#141310] px-3.5 py-1.5 text-xs font-semibold text-gold transition-colors hover:bg-gold hover:text-obsidian"
                        >
                            {copied ? (
                                <>
                                    <Check
                                        className="h-3.5 w-3.5"
                                        aria-hidden="true"
                                    />
                                    <span>Copied</span>
                                </>
                            ) : (
                                <>
                                    <Copy
                                        className="h-3.5 w-3.5"
                                        aria-hidden="true"
                                    />
                                    <span>Copy Reference</span>
                                </>
                            )}
                        </button>
                    </div>
                    <p
                        aria-live="polite"
                        className="mt-2 text-xs text-[#a9a398]"
                    >
                        {copied
                            ? 'Enquiry reference copied to your clipboard.'
                            : 'Please quote this reference if sharing additional files or context later.'}
                    </p>
                </div>

                <div className="mt-6 flex items-start gap-3 border border-white/12 bg-[#0c0b09] p-4 text-xs leading-relaxed text-[#c8c2b7]">
                    <Mail
                        className="mt-0.5 h-4 w-4 shrink-0 text-gold"
                        aria-hidden="true"
                    />
                    <p>
                        {receipt.email_acknowledgement_status === 'queued' ? (
                            <>
                                An acknowledgement email has been queued for
                                dispatch to the email address you provided. If
                                you need to share follow-up details, email{' '}
                                <a
                                    href={`mailto:${fallbackEmail}`}
                                    className="font-medium text-gold underline underline-offset-4 hover:text-champagne"
                                >
                                    {fallbackEmail}
                                </a>
                                .
                            </>
                        ) : (
                            <>
                                You submitted this enquiry using a telephone
                                contact number without an email address, so our
                                team will contact you via telephone or your
                                selected channel. Direct enquiries:{' '}
                                <a
                                    href={`mailto:${fallbackEmail}`}
                                    className="font-medium text-gold underline underline-offset-4 hover:text-champagne"
                                >
                                    {fallbackEmail}
                                </a>
                                .
                            </>
                        )}
                    </p>
                </div>

                <div className="mt-8 flex flex-wrap gap-3">
                    <PublicButton
                        href="/"
                        variant="primary"
                        surface="dark"
                        size="md"
                    >
                        Return to Homepage
                    </PublicButton>
                    <PublicButton
                        href="/services"
                        variant="outline"
                        surface="dark"
                        size="md"
                    >
                        Explore Our Services
                    </PublicButton>
                </div>
            </div>
        </PublicSection>
    );
}
