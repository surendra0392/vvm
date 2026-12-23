import type { PublicPrimaryNavKey } from '@/types/public';

const ALLOWED_SCHEMES = ['https:', 'mailto:', 'tel:'];

/**
 * Validates that a link destination is strictly safe for public rendering.
 * Permits relative internal paths (/...), section anchors (#...), https://, mailto:, and tel:.
 * Rejects javascript:, data:, vbscript:, protocol-relative //, and malformed URLs.
 */
export function isSafePublicHref(href: string | null | undefined): boolean {
    if (!href) {
        return false;
    }

    const trimmed = href.trim();
    if (trimmed === '' || trimmed.startsWith('//') || trimmed.includes('\\')) {
        return false;
    }

    if (trimmed.startsWith('/') || trimmed.startsWith('#')) {
        return !/[\r\n\t\0]/.test(trimmed);
    }

    try {
        const parsed = new URL(trimmed);
        return ALLOWED_SCHEMES.includes(parsed.protocol);
    } catch {
        return false;
    }
}

export function isExternalHref(href: string): boolean {
    return /^https:\/\//i.test(href.trim());
}

export function isDirectProtocolHref(href: string): boolean {
    const trimmed = href.trim().toLowerCase();
    return (
        trimmed.startsWith('mailto:') ||
        trimmed.startsWith('tel:') ||
        trimmed.startsWith('#')
    );
}

/**
 * Resolves canonical active state for primary navigation without highlighting
 * Home on every route or causing overlapping active states.
 */
export function isActiveNavPath(
    itemKey: PublicPrimaryNavKey | string,
    itemHref: string,
    currentPath: string,
    currentRouteName?: string | null,
): boolean {
    const cleanCurrent =
        currentPath === '/' ? '/' : currentPath.replace(/\/+$/, '');
    const cleanTarget = itemHref === '/' ? '/' : itemHref.replace(/\/+$/, '');

    if (itemKey === 'home' || cleanTarget === '/') {
        return cleanCurrent === '/' || currentRouteName === 'public.home';
    }

    if (itemKey === 'film-promotions') {
        return (
            cleanCurrent === '/film-promotions' ||
            cleanCurrent.startsWith('/film-promotions/') ||
            currentRouteName === 'public.film-promotions'
        );
    }

    if (itemKey === 'services') {
        return (
            cleanCurrent === '/services' ||
            cleanCurrent.startsWith('/services/') ||
            Boolean(currentRouteName?.startsWith('public.services.'))
        );
    }

    if (itemKey === 'industries') {
        return (
            cleanCurrent === '/industries' ||
            cleanCurrent.startsWith('/industries/') ||
            Boolean(currentRouteName?.startsWith('public.industries.'))
        );
    }

    if (itemKey === 'portfolio') {
        return (
            cleanCurrent === '/portfolio' ||
            cleanCurrent.startsWith('/portfolio/') ||
            Boolean(currentRouteName?.startsWith('public.portfolio.'))
        );
    }

    return (
        cleanCurrent === cleanTarget ||
        cleanCurrent.startsWith(`${cleanTarget}/`)
    );
}

/**
 * Extracts a safe embed URL strictly for approved YouTube or Vimeo providers.
 * Returns null for arbitrary domains, HTML snippets, or unsafe URLs.
 */
export function resolveApprovedVideoEmbedUrl(
    provider: 'youtube' | 'vimeo',
    rawUrl: string,
): string | null {
    if (!isExternalHref(rawUrl)) {
        return null;
    }

    try {
        const parsed = new URL(rawUrl.trim());
        const host = parsed.hostname.toLowerCase();

        if (provider === 'youtube') {
            let videoId: string | null = null;
            if (host === 'youtu.be') {
                videoId =
                    parsed.pathname.replace(/^\/+/, '').split('/')[0] ?? null;
            } else if (
                host === 'youtube.com' ||
                host === 'www.youtube.com' ||
                host === 'youtube-nocookie.com' ||
                host === 'www.youtube-nocookie.com'
            ) {
                if (parsed.pathname === '/watch') {
                    videoId = parsed.searchParams.get('v');
                } else if (parsed.pathname.startsWith('/embed/')) {
                    videoId =
                        parsed.pathname.slice('/embed/'.length).split('/')[0] ??
                        null;
                }
            }

            if (videoId && /^[a-zA-Z0-9_-]{11}$/.test(videoId)) {
                return `https://www.youtube-nocookie.com/embed/${videoId}?rel=0&modestbranding=1`;
            }

            return null;
        }

        if (
            provider === 'vimeo' &&
            (host === 'vimeo.com' ||
                host === 'www.vimeo.com' ||
                host === 'player.vimeo.com')
        ) {
            const match = parsed.pathname.match(
                /\/(?:video\/)?(\d{6,12})(?:\/|$)/,
            );
            if (match?.[1]) {
                return `https://player.vimeo.com/video/${match[1]}?dnt=1`;
            }
        }
    } catch {
        return null;
    }

    return null;
}

export function isSafeManagedVideoSrc(src: string): boolean {
    if (!src) {
        return false;
    }

    const trimmed = src.trim();
    if (trimmed.startsWith('/storage/') || trimmed.startsWith('/media/')) {
        return !trimmed.includes('..') && !/[\r\n\t\0]/.test(trimmed);
    }

    return isExternalHref(trimmed);
}
