/**
 * Visual Vibe Media — Centralized Public Motion Tokens & Presets
 *
 * Re-exports from the expanded Phase 09Q `resources/js/lib/motion/` architecture
 * so existing imports remain stable while new code can target focused modules.
 */
export {
    GSAP_EASE,
    MOTION_EASE,
    MOTION_EASE_EDITORIAL,
} from '@/lib/motion/easing';
export {
    MOTION_DISTANCES,
    MOTION_DURATIONS,
    MOTION_PRESET_INITIAL,
    MOTION_PRESET_VISIBLE,
    MOTION_STAGGER,
    SCROLL_TRIGGER_DEFAULTS,
    type MotionPresetName,
} from '@/lib/motion/tokens';
export { MOTION_BREAKPOINTS } from '@/lib/motion/breakpoints';
export { MOTION_CONFIG } from '@/lib/motion/config';
export {
    isReducedMotionPreferred,
    subscribeReducedMotion,
} from '@/lib/motion/reduced-motion';
