import { readConsentState } from '@/lib/consent-manager';
import type { PublicSiteData } from '@/types/public';

export type PublicAnalyticsConfig = NonNullable<PublicSiteData['analytics']>;

const FORBIDDEN_PII_KEYS = new Set([
    'name',
    'full_name',
    'email',
    'phone',
    'telephone',
    'message',
    'film_title',
    'production_house',
    'enquiry_reference',
    'reference',
    'id',
    'admin_id',
]);

declare global {
    interface Window {
        dataLayer?: Array<Record<string, unknown>>;
        gtag?: (...args: unknown[]) => void;
        fbq?: (...args: unknown[]) => void;
        __vvmLoadedProviders?: {
            ga4?: string;
            gtm?: string;
            pixel?: string;
        };
    }
}

let lastTrackedPath: string | null = null;
const SESSION_TRACKED_KEY = 'vvm_tracked_events_v1';

export function sanitizeAnalyticsPayload(
    payload: Record<string, string | number | boolean | null | undefined>,
): Record<string, string | number | boolean> {
    const clean: Record<string, string | number | boolean> = {};
    for (const [key, val] of Object.entries(payload)) {
        if (FORBIDDEN_PII_KEYS.has(key) || val === null || val === undefined) {
            continue;
        }
        if (typeof val === 'string' && val.includes('@')) {
            continue;
        }
        clean[key] = val;
    }

    return clean;
}

export function canTrackPublicAnalytics(
    config?: PublicAnalyticsConfig | null,
    consentVersion?: string,
    previewMode = false,
): boolean {
    if (typeof window === 'undefined' || previewMode || !config?.enabled) {
        return false;
    }

    if (window.location.pathname.startsWith('/admin')) {
        return false;
    }

    if (config.require_consent) {
        const consent = readConsentState(consentVersion);
        if (!consent.decided || !consent.analytics) {
            return false;
        }
    }

    return true;
}

export function initializeAuthorizedProviders(
    config?: PublicAnalyticsConfig | null,
    consentVersion?: string,
    previewMode = false,
): void {
    if (
        !canTrackPublicAnalytics(config, consentVersion, previewMode) ||
        !config
    ) {
        return;
    }

    window.__vvmLoadedProviders = window.__vvmLoadedProviders ?? {};
    window.dataLayer = window.dataLayer ?? [];

    if (
        config.ga4_id &&
        /^G-[A-Z0-9]{6,16}$/.test(config.ga4_id) &&
        window.__vvmLoadedProviders.ga4 !== config.ga4_id
    ) {
        const script = document.createElement('script');
        script.async = true;
        script.dataset.vvmProvider = 'ga4';
        script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(config.ga4_id)}`;
        document.head.appendChild(script);
        window.gtag = (...args: unknown[]) => {
            window.dataLayer?.push({ args });
        };
        window.gtag('js', new Date());
        window.gtag('config', config.ga4_id, { send_page_view: false });
        window.__vvmLoadedProviders.ga4 = config.ga4_id;
    }

    if (
        config.gtm_id &&
        /^GTM-[A-Z0-9]{4,12}$/.test(config.gtm_id) &&
        window.__vvmLoadedProviders.gtm !== config.gtm_id
    ) {
        window.dataLayer.push({
            'gtm.start': Date.now(),
            event: 'gtm.js',
        });
        const script = document.createElement('script');
        script.async = true;
        script.dataset.vvmProvider = 'gtm';
        script.src = `https://www.googletagmanager.com/gtm.js?id=${encodeURIComponent(config.gtm_id)}`;
        document.head.appendChild(script);
        window.__vvmLoadedProviders.gtm = config.gtm_id;
    }

    const consent = readConsentState(consentVersion);
    const marketingPermitted = !config.require_consent || consent.marketing;
    if (
        marketingPermitted &&
        config.meta_pixel_id &&
        /^[0-9]{8,20}$/.test(config.meta_pixel_id) &&
        window.__vvmLoadedProviders.pixel !== config.meta_pixel_id
    ) {
        const script = document.createElement('script');
        script.async = true;
        script.dataset.vvmProvider = 'meta-pixel';
        script.src = 'https://connect.facebook.net/en_US/fbevents.js';
        document.head.appendChild(script);
        window.__vvmLoadedProviders.pixel = config.meta_pixel_id;
    }
}

export function trackPublicEvent(
    eventName: string,
    payload: Record<string, string | number | boolean | null | undefined>,
    config?: PublicAnalyticsConfig | null,
    consentVersion?: string,
    dedupeToken?: string,
    previewMode = false,
): boolean {
    if (
        !canTrackPublicAnalytics(config, consentVersion, previewMode) ||
        !config
    ) {
        return false;
    }

    if (
        Array.isArray(config.allowed_events) &&
        config.allowed_events.length > 0 &&
        !config.allowed_events.includes(eventName)
    ) {
        return false;
    }

    if (dedupeToken && typeof window !== 'undefined') {
        try {
            const seenRaw = window.sessionStorage.getItem(SESSION_TRACKED_KEY);
            const seen: string[] = seenRaw
                ? (JSON.parse(seenRaw) as string[])
                : [];
            if (seen.includes(dedupeToken)) {
                return false;
            }
            window.sessionStorage.setItem(
                SESSION_TRACKED_KEY,
                JSON.stringify([...seen.slice(-25), dedupeToken]),
            );
        } catch {
            // Continue safely without crashing UI if sessionStorage is restricted.
        }
    }

    const safePayload = sanitizeAnalyticsPayload(payload);

    if (eventName === 'page_view') {
        const p = String(safePayload.path ?? window.location.pathname);
        if (lastTrackedPath === p) {
            return false;
        }
        lastTrackedPath = p;
    }

    window.dataLayer = window.dataLayer ?? [];
    window.dataLayer.push({
        event: eventName,
        ...safePayload,
    });

    if (typeof window.gtag === 'function' && config.ga4_id) {
        window.gtag('event', eventName, safePayload);
    }

    return true;
}

export function resetAnalyticsTrackerState(): void {
    lastTrackedPath = null;
}
