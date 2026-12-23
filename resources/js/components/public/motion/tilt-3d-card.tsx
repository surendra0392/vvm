import {
    useCallback,
    useRef,
    type MouseEvent,
    type PropsWithChildren,
} from 'react';
import { cn } from '@/lib/utils';

/**
 * Interactive GPU 3D perspective tilt + cursor-tracking specular gold spotlight surface.
 *
 * - Updates transform and `--mx` / `--my` CSS custom properties directly inside `requestAnimationFrame`
 *   (zero React `useState` re-renders on mousemove!).
 * - Respects touch devices and `prefers-reduced-motion` gracefully.
 */
export function Tilt3DCard({
    children,
    maxTilt = 6,
    showReticle = false,
    cursorLabel,
    className,
}: PropsWithChildren<{
    maxTilt?: number;
    showReticle?: boolean;
    cursorLabel?: string;
    className?: string;
}>) {
    const ref = useRef<HTMLDivElement | null>(null);
    const rafRef = useRef<number | null>(null);

    const handleMove = useCallback(
        (event: MouseEvent<HTMLDivElement>) => {
            const el = ref.current;
            if (
                !el ||
                typeof window === 'undefined' ||
                window.matchMedia('(prefers-reduced-motion: reduce)').matches ||
                !window.matchMedia('(hover: hover) and (pointer: fine)').matches
            ) {
                return;
            }

            const clientX = event.clientX;
            const clientY = event.clientY;

            if (rafRef.current !== null) {
                window.cancelAnimationFrame(rafRef.current);
            }

            rafRef.current = window.requestAnimationFrame(() => {
                const rect = el.getBoundingClientRect();
                const px = Math.min(
                    Math.max(
                        (clientX - rect.left) / Math.max(rect.width, 1),
                        0,
                    ),
                    1,
                );
                const py = Math.min(
                    Math.max(
                        (clientY - rect.top) / Math.max(rect.height, 1),
                        0,
                    ),
                    1,
                );

                el.style.setProperty('--mx', `${px * 100}%`);
                el.style.setProperty('--my', `${py * 100}%`);
                el.style.setProperty('--spot-opacity', '1');

                if (maxTilt > 0) {
                    const rotateY = (px - 0.5) * maxTilt * 2;
                    const rotateX = (0.5 - py) * maxTilt * 2;
                    el.style.transform = `perspective(1100px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg) translate3d(0, -3px, 0)`;
                }
            });
        },
        [maxTilt],
    );

    const handleLeave = useCallback(() => {
        const el = ref.current;
        if (!el) {
            return;
        }
        if (rafRef.current !== null && typeof window !== 'undefined') {
            window.cancelAnimationFrame(rafRef.current);
            rafRef.current = null;
        }
        el.style.setProperty('--spot-opacity', '0');
        el.style.transform =
            'perspective(1100px) rotateX(0deg) rotateY(0deg) translate3d(0, 0, 0)';
    }, []);

    return (
        <div
            ref={ref}
            data-cursor={cursorLabel}
            onMouseMove={handleMove}
            onMouseLeave={handleLeave}
            style={{
                transition:
                    'transform 420ms cubic-bezier(0.16, 1, 0.3, 1), border-color 300ms ease',
                willChange: 'transform',
            }}
            className={cn(
                'vvm-spotlight-card vvm-reticle group relative',
                className,
            )}
        >
            {showReticle ? (
                <>
                    <span
                        aria-hidden="true"
                        className="vvm-reticle-corner top-0 left-0 z-20 border-t border-l opacity-0 group-hover:opacity-100"
                    />
                    <span
                        aria-hidden="true"
                        className="vvm-reticle-corner top-0 right-0 z-20 border-t border-r opacity-0 group-hover:opacity-100"
                    />
                    <span
                        aria-hidden="true"
                        className="vvm-reticle-corner bottom-0 left-0 z-20 border-b border-l opacity-0 group-hover:opacity-100"
                    />
                    <span
                        aria-hidden="true"
                        className="vvm-reticle-corner right-0 bottom-0 z-20 border-r border-b opacity-0 group-hover:opacity-100"
                    />
                </>
            ) : null}
            {children}
        </div>
    );
}
