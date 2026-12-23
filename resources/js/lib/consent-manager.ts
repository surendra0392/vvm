export type ConsentCategory =
    'necessary' | 'preferences' | 'analytics' | 'marketing';

export type ConsentPreferencesState = {
    version: string;
    decided: boolean;
    necessary: true;
    preferences: boolean;
    analytics: boolean;
    marketing: boolean;
    updatedAt: string | null;
};

const STORAGE_KEY = 'vvm_privacy_consent_v1';
const EVENT_NAME = 'vvm:consent-updated';

export function defaultConsentState(
    version = '2026-12-draft-v1',
): ConsentPreferencesState {
    return {
        version,
        decided: false,
        necessary: true,
        preferences: false,
        analytics: false,
        marketing: false,
        updatedAt: null,
    };
}

export function readConsentState(
    version = '2026-12-draft-v1',
): ConsentPreferencesState {
    if (typeof window === 'undefined') {
        return defaultConsentState(version);
    }

    try {
        const raw = window.localStorage.getItem(STORAGE_KEY);
        if (!raw) {
            return defaultConsentState(version);
        }
        const parsed = JSON.parse(raw) as Partial<ConsentPreferencesState>;
        if (!parsed || parsed.version !== version) {
            return defaultConsentState(version);
        }

        return {
            version,
            decided: Boolean(parsed.decided),
            necessary: true,
            preferences: Boolean(parsed.preferences),
            analytics: Boolean(parsed.analytics),
            marketing: Boolean(parsed.marketing),
            updatedAt:
                typeof parsed.updatedAt === 'string' ? parsed.updatedAt : null,
        };
    } catch {
        return defaultConsentState(version);
    }
}

export function saveConsentState(
    next: Pick<
        ConsentPreferencesState,
        'preferences' | 'analytics' | 'marketing'
    >,
    version = '2026-12-draft-v1',
): ConsentPreferencesState {
    const state: ConsentPreferencesState = {
        version,
        decided: true,
        necessary: true,
        preferences: Boolean(next.preferences),
        analytics: Boolean(next.analytics),
        marketing: Boolean(next.marketing),
        updatedAt: new Date().toISOString(),
    };

    if (typeof window !== 'undefined') {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
        } catch {
            // Storage disabled; fall back cleanly in memory via event dispatch.
        }
        window.dispatchEvent(new CustomEvent(EVENT_NAME, { detail: state }));
    }

    return state;
}

export function clearConsentState(): void {
    if (typeof window === 'undefined') {
        return;
    }
    try {
        window.localStorage.removeItem(STORAGE_KEY);
    } catch {
        // Ignore storage restriction errors.
    }
    window.dispatchEvent(
        new CustomEvent(EVENT_NAME, { detail: defaultConsentState() }),
    );
}

export function subscribeConsentChanges(
    listener: (state: ConsentPreferencesState) => void,
): () => void {
    if (typeof window === 'undefined') {
        return () => {};
    }
    const handler = (ev: Event) => {
        const custom = ev as CustomEvent<ConsentPreferencesState>;
        if (custom.detail) {
            listener(custom.detail);
        }
    };
    window.addEventListener(EVENT_NAME, handler);

    return () => window.removeEventListener(EVENT_NAME, handler);
}

export function isCategoryPermitted(
    category: ConsentCategory,
    version?: string,
): boolean {
    if (category === 'necessary') {
        return true;
    }
    const state = readConsentState(version);

    return state.decided && state[category];
}
