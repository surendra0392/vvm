import { X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { readConsentState, saveConsentState } from '@/lib/consent-manager';

type ConsentCategoryDef = {
    label: string;
    description: string;
    locked?: boolean;
};

export function PrivacyPreferencesModal({
    open,
    onClose,
    version,
    categories,
    policyHref,
}: {
    open: boolean;
    onClose: () => void;
    version: string;
    categories: Record<string, ConsentCategoryDef>;
    policyHref?: string | null;
}) {
    const initial = readConsentState(version);
    const [preferences, setPreferences] = useState(initial.preferences);
    const [analytics, setAnalytics] = useState(initial.analytics);
    const [marketing, setMarketing] = useState(initial.marketing);

    useEffect(() => {
        if (open) {
            const current = readConsentState(version);
            setPreferences(current.preferences);
            setAnalytics(current.analytics);
            setMarketing(current.marketing);
        }
    }, [open, version]);

    if (!open) {
        return null;
    }

    const orderedKeys: Array<
        'necessary' | 'preferences' | 'analytics' | 'marketing'
    > = ['necessary', 'preferences', 'analytics', 'marketing'];

    const saveCurrent = () => {
        saveConsentState({ preferences, analytics, marketing }, version);
        onClose();
    };

    const acceptAll = () => {
        saveConsentState(
            { preferences: true, analytics: true, marketing: true },
            version,
        );
        onClose();
    };

    const rejectOptional = () => {
        saveConsentState(
            { preferences: false, analytics: false, marketing: false },
            version,
        );
        onClose();
    };

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="privacy-preferences-heading"
            className="fixed inset-0 z-50 flex items-center justify-center bg-obsidian/80 p-4 backdrop-blur-xs"
        >
            <div className="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-sm border border-gold/30 bg-obsidian p-6 text-ivory shadow-2xl sm:p-8">
                <div className="flex items-start justify-between gap-4 border-b border-white/10 pb-4">
                    <div>
                        <p className="font-display text-[11px] font-semibold tracking-[0.2em] text-gold uppercase">
                            Privacy Control
                        </p>
                        <h2
                            id="privacy-preferences-heading"
                            className="mt-1 font-display text-xl font-semibold text-ivory"
                        >
                            Privacy & Cookie Preferences
                        </h2>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label="Close privacy preferences"
                        className="rounded-sm border border-white/15 p-2 text-silver transition-colors hover:border-gold hover:text-ivory"
                    >
                        <X className="h-4 w-4" />
                    </button>
                </div>

                <p className="mt-4 text-sm leading-relaxed text-silver">
                    Choose how Visual Vibe Media uses optional browser storage.
                    Essential security tokens required to submit enquiries
                    safely cannot be disabled.{' '}
                    {policyHref ? (
                        <a
                            href={policyHref}
                            className="font-medium text-gold underline underline-offset-4 hover:text-champagne"
                        >
                            Read Privacy Policy
                        </a>
                    ) : null}
                </p>

                <div className="mt-6 space-y-3">
                    {orderedKeys.map((key) => {
                        const def = categories[key] ?? {
                            label:
                                key === 'necessary'
                                    ? 'Strictly Necessary'
                                    : key.charAt(0).toUpperCase() +
                                      key.slice(1),
                            description:
                                key === 'necessary'
                                    ? 'Required for CSRF security and enquiry submission.'
                                    : `Optional ${key} capabilities when enabled.`,
                            locked: key === 'necessary',
                        };
                        const checked =
                            key === 'necessary'
                                ? true
                                : key === 'preferences'
                                  ? preferences
                                  : key === 'analytics'
                                    ? analytics
                                    : marketing;

                        return (
                            <div
                                key={key}
                                className="flex items-start justify-between gap-4 rounded-sm border border-white/10 bg-[#141414] p-4"
                            >
                                <div>
                                    <label
                                        htmlFor={`consent-toggle-${key}`}
                                        className="font-display text-sm font-semibold text-ivory"
                                    >
                                        {def.label}
                                    </label>
                                    <p className="mt-1 text-xs leading-relaxed text-silver">
                                        {def.description}
                                    </p>
                                </div>
                                <input
                                    id={`consent-toggle-${key}`}
                                    type="checkbox"
                                    checked={checked}
                                    disabled={key === 'necessary'}
                                    onChange={(e) => {
                                        const val = e.target.checked;
                                        if (key === 'preferences') {
                                            setPreferences(val);
                                        } else if (key === 'analytics') {
                                            setAnalytics(val);
                                        } else if (key === 'marketing') {
                                            setMarketing(val);
                                        }
                                    }}
                                    className="mt-1 h-4 w-4 accent-gold"
                                />
                            </div>
                        );
                    })}
                </div>

                <div className="mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-white/10 pt-5">
                    <button
                        type="button"
                        onClick={rejectOptional}
                        className="rounded-sm border border-white/25 px-4 py-2 text-xs font-medium text-ivory transition-colors hover:border-white/50"
                    >
                        Reject Optional
                    </button>
                    <button
                        type="button"
                        onClick={saveCurrent}
                        className="rounded-sm border border-gold/50 px-4 py-2 text-xs font-medium text-gold transition-colors hover:border-gold hover:bg-gold/10"
                    >
                        Save Preferences
                    </button>
                    <button
                        type="button"
                        onClick={acceptAll}
                        className="rounded-sm bg-gold px-4 py-2 text-xs font-semibold text-obsidian transition-colors hover:bg-champagne"
                    >
                        Accept All
                    </button>
                </div>
            </div>
        </div>
    );
}
