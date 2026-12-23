import { Head, usePage } from '@inertiajs/react';
import type { PublicPageProps } from '@/types/public';
import type { Seo } from '@/types/seo';

type PageHeadProps = Seo & {
    jsonLd?: Array<Record<string, unknown>>;
};

function toAbsoluteUrl(raw: string | null, canonical: string): string | null {
    if (!raw) {
        return null;
    }
    if (raw.startsWith('/') && canonical) {
        try {
            return new URL(raw, canonical).toString();
        } catch {
            return raw;
        }
    }

    return raw;
}

export default function PageHead({
    title,
    description,
    canonical,
    og_title,
    og_description,
    og_type = 'website',
    og_locale = 'en_IN',
    og_image,
    twitter_card,
    twitter_title,
    twitter_description,
    twitter_image,
    twitter_site,
    image,
    robots_index = false,
    robots_follow = false,
    verification,
    jsonLd = [],
}: PageHeadProps) {
    const { publicSite } = usePage<PublicPageProps>().props;
    const siteName = publicSite?.seo_defaults?.site_name ?? 'Visual Vibe Media';

    const resolvedOgTitle = og_title ?? title;
    const resolvedOgDescription = og_description ?? description;
    const resolvedImageUrl = toAbsoluteUrl(
        image?.url ?? og_image?.src ?? null,
        canonical,
    );
    const resolvedImageAlt = image?.alt ?? og_image?.alt ?? title;
    const resolvedImageWidth = image?.width ?? og_image?.width ?? null;
    const resolvedImageHeight = image?.height ?? og_image?.height ?? null;

    const resolvedTwitterUrl =
        toAbsoluteUrl(twitter_image?.src ?? null, canonical) ??
        resolvedImageUrl;
    const resolvedTwitterAlt = twitter_image?.alt ?? resolvedImageAlt;
    const resolvedTwitterTitle = twitter_title ?? resolvedOgTitle;
    const resolvedTwitterDesc = twitter_description ?? resolvedOgDescription;
    const resolvedCard =
        twitter_card && (twitter_card !== 'summary' || !resolvedTwitterUrl)
            ? twitter_card
            : resolvedTwitterUrl
              ? 'summary_large_image'
              : 'summary';

    const googleVerify =
        verification?.google ?? publicSite?.verification?.google ?? null;
    const bingVerify =
        verification?.bing ?? publicSite?.verification?.bing ?? null;
    const robotsDirective = `${robots_index ? 'index' : 'noindex'}, ${robots_follow ? 'follow' : 'nofollow'}`;

    return (
        <Head title={title}>
            <meta head-key="robots" name="robots" content={robotsDirective} />
            <meta
                head-key="description"
                name="description"
                content={description}
            />
            <link head-key="canonical" rel="canonical" href={canonical} />
            {canonical ? (
                <link
                    head-key="hreflang-en-in"
                    rel="alternate"
                    hrefLang="en-IN"
                    href={canonical}
                />
            ) : null}
            {canonical ? (
                <link
                    head-key="hreflang-x-default"
                    rel="alternate"
                    hrefLang="x-default"
                    href={canonical}
                />
            ) : null}
            {googleVerify ? (
                <meta
                    head-key="google-site-verification"
                    name="google-site-verification"
                    content={googleVerify}
                />
            ) : null}
            {bingVerify ? (
                <meta
                    head-key="msvalidate"
                    name="msvalidate.01"
                    content={bingVerify}
                />
            ) : null}
            <meta head-key="og-type" property="og:type" content={og_type} />
            <meta
                head-key="og-locale"
                property="og:locale"
                content={og_locale}
            />
            <meta
                head-key="og-site-name"
                property="og:site_name"
                content={siteName}
            />
            <meta
                head-key="og-title"
                property="og:title"
                content={resolvedOgTitle}
            />
            <meta
                head-key="og-description"
                property="og:description"
                content={resolvedOgDescription}
            />
            <meta head-key="og-url" property="og:url" content={canonical} />
            <meta
                head-key="social-card"
                name="twitter:card"
                content={resolvedCard}
            />
            <meta
                head-key="twitter-title"
                name="twitter:title"
                content={resolvedTwitterTitle}
            />
            <meta
                head-key="twitter-description"
                name="twitter:description"
                content={resolvedTwitterDesc}
            />
            {twitter_site ? (
                <meta
                    head-key="twitter-site"
                    name="twitter:site"
                    content={twitter_site}
                />
            ) : null}
            {resolvedImageUrl ? (
                <meta
                    head-key="og-image"
                    property="og:image"
                    content={resolvedImageUrl}
                />
            ) : null}
            {resolvedImageUrl ? (
                <meta
                    head-key="og-image-alt"
                    property="og:image:alt"
                    content={resolvedImageAlt}
                />
            ) : null}
            {resolvedImageUrl && resolvedImageWidth ? (
                <meta
                    head-key="og-image-width"
                    property="og:image:width"
                    content={String(resolvedImageWidth)}
                />
            ) : null}
            {resolvedImageUrl && resolvedImageHeight ? (
                <meta
                    head-key="og-image-height"
                    property="og:image:height"
                    content={String(resolvedImageHeight)}
                />
            ) : null}
            {resolvedTwitterUrl ? (
                <meta
                    head-key="twitter-image"
                    name="twitter:image"
                    content={resolvedTwitterUrl}
                />
            ) : null}
            {resolvedTwitterUrl ? (
                <meta
                    head-key="twitter-image-alt"
                    name="twitter:image:alt"
                    content={resolvedTwitterAlt}
                />
            ) : null}
            {jsonLd.map((entry, idx) => (
                <script
                    key={`ld-${idx}`}
                    head-key={`ld-${idx}`}
                    type="application/ld+json"
                >
                    {JSON.stringify(entry).replace(/</g, '\\u003c')}
                </script>
            ))}
        </Head>
    );
}
