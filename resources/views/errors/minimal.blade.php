<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <meta name="theme-color" content="#0E0E0E">
        <link rel="icon" href="/favicon.ico" sizes="48x48">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-dark-32x32.png" media="(prefers-color-scheme: dark)">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-light-32x32.png" media="(prefers-color-scheme: light)">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
        <title>@yield('code') — Visual Vibe Media</title>
        @if (Illuminate\Support\Facades\Vite::isRunningHot() || is_file(public_path('build/manifest.json')))
            @vite('resources/css/app.css')
        @endif
        <style>
            :root {
                --vvm-obsidian: #0E0E0E;
                --vvm-graphite: #242424;
                --vvm-ivory: #FAF8F3;
                --vvm-gold: #D9B978;
                --vvm-silver: #A6A6A6;
            }
            body.vvm-error-body {
                margin: 0;
                min-height: 100svh;
                background-color: var(--vvm-obsidian);
                color: var(--vvm-ivory);
                font-family: 'Poppins', ui-sans-serif, system-ui, -apple-system, sans-serif;
                display: flex;
                flex-direction: column;
            }
            .vvm-error-display {
                font-family: 'Montserrat Variable', 'Montserrat', ui-sans-serif, system-ui, -apple-system, sans-serif;
            }
        </style>
    </head>
    <body class="theme-public vvm-error-body bg-background font-sans text-foreground antialiased">
        <header class="w-full border-b border-white/10">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-5 sm:px-10">
                <a href="{{ url('/') }}" aria-label="Visual Vibe Media Home" class="inline-flex items-center focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#D9B978]">
                    <img src="/images/brand/vvm-logo-dark.png" alt="Visual Vibe Media" width="1810" height="289" class="h-7 w-auto object-contain sm:h-8">
                </a>
                <a href="mailto:{{ config('site.email', 'info@visualvibemedia.in') }}" class="text-xs font-medium tracking-wider text-[#A6A6A6] transition-colors hover:text-[#D9B978]">
                    {{ config('site.email', 'info@visualvibemedia.in') }}
                </a>
            </div>
        </header>

        <main class="relative mx-auto flex w-full max-w-7xl flex-1 items-center overflow-hidden px-6 py-20 sm:px-10">
            <img src="/images/brand/vvm-symbol-gold.png" alt="" aria-hidden="true" class="pointer-events-none absolute right-8 top-1/2 hidden w-[26rem] -translate-y-1/2 select-none opacity-[0.06] sm:block lg:w-[34rem]">
            <span aria-hidden="true" class="vvm-error-display pointer-events-none absolute right-6 top-1/2 -translate-y-1/2 select-none text-[clamp(8rem,26vw,22rem)] font-black leading-none text-[#D9B978]/[0.05]">
                @yield('code')
            </span>
            <div class="relative z-10 max-w-2xl">
                <p class="vvm-error-display mb-4 inline-flex items-center gap-3 text-xs font-semibold tracking-[0.26em] text-[#D9B978] uppercase">
                    <span class="inline-block h-px w-8 bg-[#D9B978]" aria-hidden="true"></span>
                    Error @yield('code')
                </p>
                <h1 class="vvm-error-display text-4xl font-bold tracking-tight text-[#FAF8F3] sm:text-6xl">
                    @yield('message')
                </h1>
                <p class="mt-5 max-w-xl text-base leading-relaxed text-[#B8B2A6]">
                    @yield('description', 'The requested resource could not be presented right now. Return to the main page or reach our team directly.')
                </p>
                <div class="mt-9 flex flex-wrap items-center gap-4">
                    <a
                        href="{{ url('/') }}"
                        class="vvm-error-display inline-flex min-h-11 items-center gap-2 rounded-[2px] bg-[#D9B978] px-7 py-3 text-xs font-semibold tracking-[0.15em] text-[#0E0E0E] uppercase transition-colors hover:bg-[#E9D8B4]"
                    >
                        Return Home
                    </a>
                    <a
                        href="{{ url('/contact') }}"
                        class="vvm-error-display inline-flex min-h-11 items-center gap-2 rounded-[2px] border border-white/22 px-7 py-3 text-xs font-semibold tracking-[0.15em] text-[#FAF8F3] uppercase transition-colors hover:border-[#D9B978] hover:text-[#D9B978]"
                    >
                        Contact Studio
                    </a>
                </div>
            </div>
        </main>

        <footer class="w-full border-t border-white/10">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-6 py-6 text-xs text-[#A6A6A6] sm:flex-row sm:items-center sm:justify-between sm:px-10">
                <span>&copy; {{ date('Y') }} Visual Vibe Media. All Rights Reserved.</span>
                <span>We Create. We Connect. We Make Brands Visible.</span>
            </div>
        </footer>
    </body>
</html>
