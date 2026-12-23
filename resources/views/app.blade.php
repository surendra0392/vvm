<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0E0E0E">
        @php($faviconUrl = $page['props']['publicSite']['brand']['favicon'] ?? null)
        @if($faviconUrl)
            <link rel="icon" href="{{ $faviconUrl }}">
            <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
        @else
            <link rel="icon" href="/favicon.ico" sizes="48x48">
            <link rel="icon" type="image/png" sizes="32x32" href="/favicon-dark-32x32.png" media="(prefers-color-scheme: dark)">
            <link rel="icon" type="image/png" sizes="32x32" href="/favicon-light-32x32.png" media="(prefers-color-scheme: light)">
            <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
            <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
            <link rel="manifest" href="/site.webmanifest">
        @endif
        @if(!request()->is('admin', 'admin/*'))
            <link rel="sitemap" type="application/xml" title="Sitemap" href="{{ rtrim(config('site.canonical_url'), '/') }}/sitemap.xml">
            @php($gVerify = $page['props']['publicSite']['verification']['google'] ?? null)
            @php($bVerify = $page['props']['publicSite']['verification']['bing'] ?? null)
            @if(is_string($gVerify) && $gVerify !== '')
                <meta name="google-site-verification" content="{{ $gVerify }}">
            @endif
            @if(is_string($bVerify) && $bVerify !== '')
                <meta name="msvalidate.01" content="{{ $bVerify }}">
            @endif
        @endif
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        <x-inertia::head>
            @php($seoProps = is_array($page['props']['seo'] ?? null) ? $page['props']['seo'] : null)
            @php($siteName = $page['props']['publicSite']['seo_defaults']['site_name'] ?? config('app.name'))
            @if(!request()->is('admin', 'admin/*') && is_array($seoProps))
                @php($metaTitle = (string) ($seoProps['title'] ?? config('app.name')))
                @php($metaDescription = (string) ($seoProps['description'] ?? ''))
                @php($canonicalUrl = (string) ($seoProps['canonical'] ?? ''))
                @php($robotsIndex = (bool) ($seoProps['robots_index'] ?? false))
                @php($robotsFollow = (bool) ($seoProps['robots_follow'] ?? false))
                @php($robotsDirective = ($robotsIndex ? 'index' : 'noindex').', '.($robotsFollow ? 'follow' : 'nofollow'))
                @php($ogTitle = (string) ($seoProps['og_title'] ?? $metaTitle))
                @php($ogDesc = (string) ($seoProps['og_description'] ?? $metaDescription))
                @php($rawImgSrc = $seoProps['image']['url'] ?? $seoProps['og_image']['src'] ?? null)
                @php($ogImageUrl = is_string($rawImgSrc) && $rawImgSrc !== '' ? (str_starts_with($rawImgSrc, '/') && $canonicalUrl !== '' ? rtrim(config('site.canonical_url'), '/').$rawImgSrc : $rawImgSrc) : null)
                @php($ogImageAlt = (string) ($seoProps['image']['alt'] ?? $seoProps['og_image']['alt'] ?? $metaTitle))
                @php($ogImageW = $seoProps['image']['width'] ?? $seoProps['og_image']['width'] ?? null)
                @php($ogImageH = $seoProps['image']['height'] ?? $seoProps['og_image']['height'] ?? null)
                @php($rawTwSrc = $seoProps['twitter_image']['src'] ?? null)
                @php($twImageUrl = is_string($rawTwSrc) && $rawTwSrc !== '' ? (str_starts_with($rawTwSrc, '/') && $canonicalUrl !== '' ? rtrim(config('site.canonical_url'), '/').$rawTwSrc : $rawTwSrc) : $ogImageUrl)
                @php($twCard = (string) ($seoProps['twitter_card'] ?? ($twImageUrl ? 'summary_large_image' : 'summary')))
                @php($jsonLdList = [])
                @foreach(['homepage', 'about', 'servicesPage', 'serviceDetail', 'industriesPage', 'industryDetail', 'portfolioIndex', 'projectDetail', 'filmPromotions', 'contactPage', 'legal', 'customPage'] as $ldContainerKey)
                    @if(is_array($page['props'][$ldContainerKey]['json_ld'] ?? null))
                        @php($jsonLdList = $page['props'][$ldContainerKey]['json_ld'])
                        @break
                    @endif
                @endforeach
                <title data-inertia="">{{ $metaTitle }}</title>
                <meta data-inertia="robots" name="robots" content="{{ $robotsDirective }}">
                <meta data-inertia="description" name="description" content="{{ $metaDescription }}">
                @if($canonicalUrl !== '')
                    <link data-inertia="canonical" rel="canonical" href="{{ $canonicalUrl }}">
                    <link data-inertia="hreflang-en-in" rel="alternate" hreflang="en-IN" href="{{ $canonicalUrl }}">
                    <link data-inertia="hreflang-x-default" rel="alternate" hreflang="x-default" href="{{ $canonicalUrl }}">
                @endif
                <meta data-inertia="og-type" property="og:type" content="{{ $seoProps['og_type'] ?? 'website' }}">
                <meta data-inertia="og-locale" property="og:locale" content="{{ $seoProps['og_locale'] ?? 'en_IN' }}">
                <meta data-inertia="og-site-name" property="og:site_name" content="{{ $siteName }}">
                <meta data-inertia="og-title" property="og:title" content="{{ $ogTitle }}">
                <meta data-inertia="og-description" property="og:description" content="{{ $ogDesc }}">
                @if($canonicalUrl !== '')
                    <meta data-inertia="og-url" property="og:url" content="{{ $canonicalUrl }}">
                @endif
                <meta data-inertia="social-card" name="twitter:card" content="{{ $twCard }}">
                <meta data-inertia="twitter-title" name="twitter:title" content="{{ $seoProps['twitter_title'] ?? $ogTitle }}">
                <meta data-inertia="twitter-description" name="twitter:description" content="{{ $seoProps['twitter_description'] ?? $ogDesc }}">
                @if(!empty($seoProps['twitter_site']))
                    <meta data-inertia="twitter-site" name="twitter:site" content="{{ $seoProps['twitter_site'] }}">
                @endif
                @if($ogImageUrl)
                    <meta data-inertia="og-image" property="og:image" content="{{ $ogImageUrl }}">
                    <meta data-inertia="og-image-alt" property="og:image:alt" content="{{ $ogImageAlt }}">
                    @if($ogImageW)
                        <meta data-inertia="og-image-width" property="og:image:width" content="{{ $ogImageW }}">
                    @endif
                    @if($ogImageH)
                        <meta data-inertia="og-image-height" property="og:image:height" content="{{ $ogImageH }}">
                    @endif
                @endif
                @if($twImageUrl)
                    <meta data-inertia="twitter-image" name="twitter:image" content="{{ $twImageUrl }}">
                    <meta data-inertia="twitter-image-alt" name="twitter:image:alt" content="{{ $seoProps['twitter_image']['alt'] ?? $ogImageAlt }}">
                @endif
                @foreach($jsonLdList as $ldIdx => $ldEntry)
                    <script data-inertia="ld-{{ $ldIdx }}" type="application/ld+json">{!! str_replace('<', '\u003c', json_encode($ldEntry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}') !!}</script>
                @endforeach
            @else
                <title data-inertia="">{{ config('app.name') }}</title>
                <meta data-inertia="robots" name="robots" content="noindex, nofollow">
            @endif
        </x-inertia::head>
    </head>
    <body class="antialiased">
        <x-inertia::app />
    </body>
</html>
