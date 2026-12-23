/**
 * Global studio atmosphere mounted once in `PublicLayout`:
 * ultra-subtle cinema film-grain overlay (pointer-events-none, CSP-safe SVG fractal noise)
 * plus a fixed top-edge ambient champagne vignette.
 */
export function AmbientBackdrop() {
    return (
        <>
            <div aria-hidden="true" className="vvm-film-grain" />
            <div
                aria-hidden="true"
                className="pointer-events-none fixed inset-x-0 top-0 z-0 h-[42rem] bg-[radial-gradient(60%_50%_at_50%_0%,rgba(217,185,120,0.055),transparent_72%)]"
            />
        </>
    );
}
