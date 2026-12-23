import { useRef, useState } from 'react';
import { useCinematicScene } from '@/hooks/use-cinematic-scene';
import { GSAP_EASE } from '@/lib/motion/easing';
import { MOTION_DURATIONS, SCROLL_TRIGGER_DEFAULTS } from '@/lib/motion/tokens';

/**
 * Accessible numeric reveal strictly for verified metrics.
 * Initial SSR and reduced-motion views immediately show the exact authoritative string;
 * interactive desktop browsers smoothly count numeric portions without fabricating values.
 */
export function AnimatedCounter({
    value,
    className,
}: {
    value: string;
    className?: string;
}) {
    const ref = useRef<HTMLSpanElement>(null);
    const [display, setDisplay] = useState(value);

    const parsed = /^([^0-9-]*)(-?\d+(?:\.\d+)?)(.*)$/.exec(value.trim());
    const targetNum = parsed ? Number.parseFloat(parsed[2]) : null;
    const decimals =
        parsed && parsed[2].includes('.') ? parsed[2].split('.')[1].length : 0;

    useCinematicScene(
        ref,
        ({ gsap }) => {
            if (!ref.current || parsed === null || targetNum === null) {
                return;
            }

            const rect = ref.current.getBoundingClientRect();
            if (rect.top <= window.innerHeight * 0.9) {
                return;
            }

            const counter = { current: 0 };
            gsap.to(counter, {
                current: targetNum,
                duration: MOTION_DURATIONS.hero,
                ease: GSAP_EASE.editorial,
                scrollTrigger: {
                    trigger: ref.current,
                    start: SCROLL_TRIGGER_DEFAULTS.start,
                    once: true,
                },
                onUpdate: () => {
                    const formatted =
                        decimals > 0
                            ? counter.current.toFixed(decimals)
                            : String(Math.round(counter.current));
                    setDisplay(`${parsed[1]}${formatted}${parsed[3]}`);
                },
                onComplete: () => {
                    setDisplay(value);
                },
            });
        },
        [value],
    );

    return (
        <span ref={ref} aria-label={value} className={className}>
            <span aria-hidden="true">{display}</span>
        </span>
    );
}
