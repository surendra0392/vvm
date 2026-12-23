import type { PropsWithChildren } from 'react';
import SkipLink from '@/components/shared/skip-link';

export default function AdminAuthLayout({ children }: PropsWithChildren) {
    return (
        <div className="min-h-svh bg-ivory text-obsidian lg:grid lg:grid-cols-2">
            <SkipLink />
            <aside className="relative isolate flex flex-col overflow-hidden bg-obsidian px-6 py-8 text-ivory sm:px-12 lg:justify-between lg:px-16 lg:py-16">
                <div
                    aria-hidden
                    className="pointer-events-none absolute inset-0 -z-10 hidden overflow-hidden lg:block"
                >
                    <div className="absolute right-[-12rem] bottom-[-18rem] size-[44rem] rotate-45 border border-gold/30 bg-graphite" />
                    <div className="absolute right-[-7rem] bottom-[-21rem] size-[44rem] rotate-45 border border-gold/20" />
                    <div className="absolute top-24 -left-24 size-64 rotate-45 border border-gold/15" />
                    <img
                        src="/images/brand/vvm-symbol-gold.png"
                        alt=""
                        className="absolute right-8 bottom-12 w-80 opacity-[0.08] select-none"
                    />
                </div>
                <div>
                    <img
                        src="/images/brand/vvm-logo-dark.png"
                        alt="Visual Vibe Media"
                        width={1810}
                        height={289}
                        className="h-9 w-auto object-contain select-none"
                    />
                    <p className="mt-3 text-xs font-medium tracking-[0.26em] text-gold uppercase">
                        Administration
                    </p>
                </div>
                <p className="hidden max-w-xl font-display text-5xl leading-tight font-semibold text-balance lg:block">
                    We Create. We Connect. We Make Brands Visible.
                </p>
                <span
                    aria-hidden
                    className="hidden h-px w-16 bg-gold lg:block"
                />
            </aside>
            <main
                id="main-content"
                tabIndex={-1}
                className="grid place-items-center px-6 py-12 sm:px-12 lg:py-16"
            >
                <div className="w-full max-w-md">{children}</div>
            </main>
        </div>
    );
}
