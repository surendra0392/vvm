import { useEffect, useRef, type RefObject } from 'react';

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

/**
 * Manages accessible modal/drawer keyboard focus trapping, Escape dismissal,
 * body scroll locking, and focus restoration to the triggering control on close.
 */
export function useFocusTrap({
    active,
    containerRef,
    onClose,
    lockScroll = true,
}: {
    active: boolean;
    containerRef: RefObject<HTMLElement | null>;
    onClose: () => void;
    lockScroll?: boolean;
}) {
    const onCloseRef = useRef(onClose);
    useEffect(() => {
        onCloseRef.current = onClose;
    }, [onClose]);

    useEffect(() => {
        if (!active || typeof document === 'undefined') {
            return;
        }

        const previouslyFocused = document.activeElement as HTMLElement | null;
        const previousOverflow = document.body.style.overflow;

        if (lockScroll) {
            document.body.style.overflow = 'hidden';
        }

        const getFocusable = (): HTMLElement[] => {
            if (!containerRef.current) {
                return [];
            }
            return Array.from(
                containerRef.current.querySelectorAll<HTMLElement>(
                    FOCUSABLE_SELECTOR,
                ),
            ).filter(
                (el) =>
                    !el.hasAttribute('disabled') &&
                    el.getAttribute('aria-hidden') !== 'true',
            );
        };

        const initialFocusable = getFocusable();
        if (initialFocusable.length > 0) {
            initialFocusable[0].focus();
        } else {
            containerRef.current?.focus();
        }

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                onCloseRef.current();
                return;
            }

            if (event.key !== 'Tab') {
                return;
            }

            const focusables = getFocusable();
            if (focusables.length === 0) {
                event.preventDefault();
                return;
            }

            const first = focusables[0];
            const last = focusables[focusables.length - 1];

            if (event.shiftKey) {
                if (
                    document.activeElement === first ||
                    !containerRef.current?.contains(document.activeElement)
                ) {
                    event.preventDefault();
                    last.focus();
                }
            } else if (document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        };

        document.addEventListener('keydown', handleKeyDown);

        return () => {
            document.removeEventListener('keydown', handleKeyDown);
            if (lockScroll) {
                document.body.style.overflow = previousOverflow;
            }
            if (
                previouslyFocused &&
                typeof previouslyFocused.focus === 'function' &&
                document.contains(previouslyFocused)
            ) {
                previouslyFocused.focus();
            }
        };
    }, [active, containerRef, lockScroll]);
}
