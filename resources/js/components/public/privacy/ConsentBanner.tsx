import { useEffect, useState } from 'react';
import {
    readConsentState,
    saveConsentState,
    subscribeConsentChanges,
} from '@/lib/consent-manager';
import type { PublicSiteData } from '@/types/public';
import { PrivacyPreferencesModal } from './PrivacyPreferencesModal';

export function ConsentBanner({
    site,
    manageOpen,
    onManageOpenChange,
}: {
    site: PublicSiteData;
    manageOpen: boolean;
    onManageOpenChange: (open: boolean) => void;
}) {
    const consentCfg = site.consent;
    const version = consentCfg?.version ?? '2026-12-draft-v1';
    const bannerEnabled = Boolean(consentCfg?.enabled);

    const [mounted, setMounted] = useState(false);
    const [decided, setDecided] = useState<boolean>(true);

    useEffect(() => {
        setMounted(true);
        setDecided(readConsentState(version).decided);

        return subscribeConsentChanges((next) => {
            setDecided(next.decided);
        });
    }, [version]);

    const handleAcceptAll = () => {
        saveConsentState(
            { preferences: true, analytics: true, marketing: true },
            version,
        );
    };

    const handleRejectOptional = () => {
        saveConsentState(
            { preferences: false, analytics: false, marketing: false },
            version,
        );
    };

    return (
        <>
            {mounted && bannerEnabled && !decided ? (
                <aside
                    aria-label="Privacy and cookie notice"
                    className="fixed right-4 bottom-4 left-4 z-40 mx-auto max-w-4xl rounded-sm border border-gold/35 bg-obsidian/95 p-5 text-ivory shadow-2xl backdrop-blur-sm sm:p-6"
                >
                    <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div className="max-w-2xl space-y-1.5">
                            <p className="font-display text-sm font-semibold text-gold">
                                {consentCfg?.heading ??
                                    'Your Privacy & Cookie Preferences'}
                            </p>
                            <p className="text-xs leading-relaxed text-silver">
                                {consentCfg?.description ??
                                    'Strictly necessary session storage protects forms and security. Optional analytics remain off unless you accept.'}{' '}
                                {consentCfg?.privacy_policy_href ? (
                                    <a
                                        href={consentCfg.privacy_policy_href}
                                        className="font-medium text-ivory underline underline-offset-4 hover:text-gold"
                                    >
                                        Privacy Policy
                                    </a>
                                ) : null}
                            </p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2.5 shrink-0">
                            <button
                                type="button"
                                onClick={handleRejectOptional}
                                className="rounded-sm border border-white/25 px-3.5 py-2 text-xs font-medium text-ivory transition-colors hover:border-white/50"
                            >
                                Reject Optional
                            </button>
                            <button
                                type="button"
                                onClick={() => onManageOpenChange(true)}
                                className="rounded-sm border border-gold/45 px-3.5 py-2 text-xs font-medium text-gold transition-colors hover:border-gold"
                            >
                                Manage Preferences
                            </button>
                            <button
                                type="button"
                                onClick={handleAcceptAll}
                                className="rounded-sm bg-gold px-4 py-2 text-xs font-semibold text-obsidian transition-colors hover:bg-champagne"
                            >
                                Accept All
                            </button>
                        </div>
                    </div>
                </aside>
            ) : null}

            <PrivacyPreferencesModal
                open={manageOpen}
                onClose={() => onManageOpenChange(false)}
                version={version}
                categories={consentCfg?.categories ?? {}}
                policyHref={consentCfg?.privacy_policy_href}
            />
        </>
    );
}
