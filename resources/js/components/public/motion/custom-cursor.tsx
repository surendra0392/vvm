import { m, useMotionValue, useSpring } from 'motion/react';
import { useEffect, useState } from 'react';
import { useMotionPreference } from '@/hooks/motion/use-motion-preference';

type CursorMode = 'default' | 'pointer' | 'label' | 'text';

/**
 * Dual-layer magnetic studio cursor for desktop fine-pointer devices.
 *
 * - Driven exclusively by Motion `useMotionValue` + `useSpring` (zero React tree re-renders on move).
 * - Automatically detects `[data-cursor="VIEW"]` / `EXPLORE` / `OPEN` / `PLAY` / `START` / `DRAG`,
 *   standard interactive controls (`a`, `button`), and form fields (restoring native text caret).
 * - Strictly disabled on touch devices, SSR, admin preview, and `prefers-reduced-motion`.
 */
export function CustomCursor({ disabled = false }: { disabled?: boolean }) {
    const { prefersReducedMotion, mounted } = useMotionPreference();
    const [enabled, setEnabled] = useState(false);
    const [visible, setVisible] = useState(false);
    const [pressed, setPressed] = useState(false);
    const [mode, setMode] = useState<CursorMode>('default');
    const [label, setLabel] = useState<string>('');

    const rawX = useMotionValue(-100);
    const rawY = useMotionValue(-100);

    const ringX = useSpring(rawX, { stiffness: 260, damping: 26, mass: 0.45 });
    const ringY = useSpring(rawY, { stiffness: 260, damping: 26, mass: 0.45 });

    useEffect(() => {
        if (
            !mounted ||
            disabled ||
            prefersReducedMotion ||
            typeof window === 'undefined'
        ) {
            return;
        }

        const finePointer = window.matchMedia(
            '(hover: hover) and (pointer: fine)',
        );
        if (!finePointer.matches) {
            return;
        }

        setEnabled(true);
        document.documentElement.classList.add('vvm-cursor-enabled');

        const resolveTarget = (target: EventTarget | null) => {
            if (!(target instanceof Element)) {
                setMode('default');
                setLabel('');
                return;
            }

            if (
                target.closest(
                    'input, textarea, select, [contenteditable="true"]',
                )
            ) {
                setMode('text');
                setLabel('');
                return;
            }

            const labeled = target.closest<HTMLElement>('[data-cursor]');
            if (labeled) {
                const text = labeled.dataset.cursor?.trim();
                if (text) {
                    setMode('label');
                    setLabel(text.toUpperCase());
                    return;
                }
            }

            if (
                target.closest(
                    'a, button, [role="button"], [role="tab"], summary',
                )
            ) {
                setMode('pointer');
                setLabel('');
                return;
            }

            setMode('default');
            setLabel('');
        };

        const handleMove = (event: PointerEvent) => {
            if (event.pointerType === 'touch') {
                return;
            }
            rawX.set(event.clientX);
            rawY.set(event.clientY);
            setVisible(true);
            resolveTarget(event.target);
        };

        const handleDown = () => setPressed(true);
        const handleUp = () => setPressed(false);
        const handleLeave = () => setVisible(false);
        const handleScroll = () => {
            setMode('default');
            setLabel('');
        };

        window.addEventListener('pointermove', handleMove, { passive: true });
        window.addEventListener('pointerdown', handleDown, { passive: true });
        window.addEventListener('pointerup', handleUp, { passive: true });
        window.addEventListener('scroll', handleScroll, { passive: true });
        window.addEventListener('blur', handleLeave);
        document.addEventListener('pointerleave', handleLeave);

        return () => {
            document.documentElement.classList.remove('vvm-cursor-enabled');
            window.removeEventListener('pointermove', handleMove);
            window.removeEventListener('pointerdown', handleDown);
            window.removeEventListener('pointerup', handleUp);
            window.removeEventListener('scroll', handleScroll);
            window.removeEventListener('blur', handleLeave);
            document.removeEventListener('pointerleave', handleLeave);
        };
    }, [mounted, disabled, prefersReducedMotion, rawX, rawY]);

    if (!enabled || disabled || prefersReducedMotion) {
        return null;
    }

    const ringSize =
        mode === 'label' ? 74 : mode === 'pointer' ? 50 : pressed ? 26 : 34;
    const isHidden = !visible || mode === 'text';

    return (
        <div
            aria-hidden="true"
            className="pointer-events-none fixed inset-0 z-[80] hidden overflow-hidden md:block"
        >
            {/* Outer magnetic ring / translucent obsidian-gold medallion */}
            <m.div
                style={{
                    x: ringX,
                    y: ringY,
                    translateX: '-50%',
                    translateY: '-50%',
                }}
                animate={{
                    width: ringSize,
                    height: ringSize,
                    opacity: isHidden ? 0 : 1,
                    scale: pressed ? 0.88 : 1,
                    backgroundColor:
                        mode === 'label'
                            ? 'rgba(10, 10, 10, 0.82)'
                            : mode === 'pointer'
                              ? 'rgba(217, 185, 120, 0.05)'
                              : 'rgba(14, 14, 14, 0)',
                    borderColor:
                        mode === 'label'
                            ? 'rgba(217, 185, 120, 0.92)'
                            : mode === 'pointer'
                              ? 'rgba(217, 185, 120, 0.85)'
                              : 'rgba(217, 185, 120, 0.5)',
                }}
                transition={{
                    type: 'spring',
                    stiffness: 340,
                    damping: 26,
                    mass: 0.4,
                }}
                className={`fixed top-0 left-0 flex items-center justify-center rounded-full border ${
                    mode === 'label' ? 'backdrop-blur-[6px]' : ''
                }`}
            >
                {mode === 'label' && label ? (
                    <span className="font-display text-[9px] font-bold tracking-[0.2em] text-champagne">
                        {label}
                    </span>
                ) : null}
            </m.div>

            {/* Precision inner gold dot */}
            <m.div
                style={{
                    x: rawX,
                    y: rawY,
                    translateX: '-50%',
                    translateY: '-50%',
                }}
                animate={{
                    opacity: isHidden || mode === 'label' ? 0 : 1,
                    scale: pressed ? 0.65 : mode === 'pointer' ? 0.55 : 1,
                }}
                transition={{ duration: 0.16 }}
                className="fixed top-0 left-0 h-1.5 w-1.5 rounded-full bg-gold shadow-[0_0_10px_rgba(217,185,120,0.85)]"
            />
        </div>
    );
}
