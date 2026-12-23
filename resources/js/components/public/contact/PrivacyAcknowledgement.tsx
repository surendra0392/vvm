import { Link } from '@inertiajs/react';
import { PublicCheckbox } from '@/components/public/forms/form-primitives';
import type { ContactPrivacyNotice } from '@/types/contact';

export function PrivacyAcknowledgement({
    privacy,
    checked,
    onChange,
    error,
}: {
    privacy: ContactPrivacyNotice;
    checked: boolean;
    onChange: (next: boolean) => void;
    error?: string;
}) {
    return (
        <div className="space-y-2 border border-white/14 bg-[#0c0b09] p-4">
            <PublicCheckbox
                id="enquiry-privacy-consent"
                name="privacy_consent"
                required
                checked={checked}
                onChange={(e) => onChange(e.target.checked)}
                theme="dark"
                error={error}
                label={
                    <span>
                        {privacy.statement}{' '}
                        {privacy.available && privacy.href ? (
                            <Link
                                href={privacy.href}
                                className="font-medium text-gold underline underline-offset-4 hover:text-champagne"
                            >
                                View Privacy Policy
                            </Link>
                        ) : (
                            <span className="text-xs text-[#a9a398]">
                                (Privacy Policy document pending final
                                publication approval.)
                            </span>
                        )}
                    </span>
                }
            />
            <p className="text-[11px] leading-relaxed text-[#a9a398]">
                Submitting an enquiry does not subscribe you to marketing
                newsletters or establish a binding commercial agreement.
            </p>
        </div>
    );
}
