import { m } from 'motion/react';
import { useEffect, useRef, useState, type PropsWithChildren } from 'react';
import { useMotionPreference } from '@/hooks/motion/use-motion-preference';
import { MOTION_EASE_EDITORIAL } from '@/lib/public/motion';
import { cn } from '@/lib/utils';

/**
 * Architectural clip-mask upward entrance reveal for display headings & hero statements.
 *
 * - Keeps exactly ONE semantic text node in the DOM (100% SSR & SEO-safe).
 * - Above-the-fold text animates instantaneously or stays visible without flashing hidden.
 */
export function MaskTextReveal({
    children,
    delay = 0,
    aboveFold = false,
    className,
}: PropsWithChildren<{
    delay?: number;
    aboveFold?: boolean;
    className?: string;
}>) {
    const { prefersReducedMotion, mounted } = useMotionPreference();
    const ref = useRef<HTMLDivElement | null>(null);
    const [animateOnScroll, setAnimateOnScroll] = useState(false);

    useEffect(() => {
        if (
            aboveFold ||
            prefersReducedMotion ||
            typeof window === 'undefined' ||
            !ref.current
        ) {
            return;
        }
        const rect = ref.current.getBoundingClientRect();
        if (rect.top > window.innerHeight * 0.94) {
            setAnimateOnScroll(true);
        }
    }, [aboveFold, prefersReducedMotion]);

    if (!mounted || prefersReducedMotion || (!aboveFold && !animateOnScroll)) {
        return (
            <div ref={ref} className={cn('overflow-hidden', className)}>
                {children}
            </div>
        );
    }

    if (aboveFold) {
        return (
            <div className={cn('overflow-hidden', className)}>
                <m.div
                    initial={{ y: '18%', opacity: 0.92 }}
                    animate={{ y: '0%', opacity: 1 }}
                    transition={{
                        duration: 0.85,
                        delay,
                        ease: [0.16, 1, 0.3, 1],
                    }}
                >
                    {children}
                </m.div>
            </div>
        );
    }

    return (
        <div ref={ref} className={cn('overflow-hidden', className)}>
            <m.div
                initial={{ y: '48%', opacity: 0 }}
                whileInView={{ y: '0%', opacity: 1 }}
                viewport={{ once: true, amount: 0.15 }}
                transition={{
                    duration: 0.78,
                    delay,
                    ease: MOTION_EASE_EDITORIAL,
                }}
            >
                {children}
            </m.div>
        </div>
    );
}
