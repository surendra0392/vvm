import { MOTION_EASE } from './easing';

export const MOTION_DURATIONS = {
    immediate: 0.14,
    micro: 0.18,
    ui: 0.28,
    nav: 0.32,
    reveal: 0.58,
    hero: 0.72,
    cinematic: 0.82,
    heroCrossfade: 0.9,
    pageTransition: 0.22,
} as const;

export const MOTION_STAGGER = {
    tight: 0.055,
    standard: 0.08,
    relaxed: 0.11,
    /** Caps total stagger accumulation on large grids so content remains prompt */
    maxCumulativeDelay: 0.4,
} as const;

export const MOTION_DISTANCES = {
    desktopRevealY: 20,
    tabletRevealY: 14,
    mobileRevealY: 10,
    maskSlideX: 28,
    parallaxDesktopPercent: 7,
} as const;

export const SCROLL_TRIGGER_DEFAULTS = {
    start: 'top 88%',
    scrubStart: 'top bottom',
    scrubEnd: 'bottom top',
    once: true,
} as const;

export type MotionPresetName =
    'none' | 'fade' | 'fadeUp' | 'scaleIn' | 'tiltUp';

export const MOTION_PRESET_INITIAL: Record<
    Exclude<MotionPresetName, 'none'>,
    {
        opacity: number;
        y?: number;
        scale?: number;
        rotateX?: number;
        transformPerspective?: number;
    }
> = {
    fade: { opacity: 0 },
    fadeUp: { opacity: 0, y: 18 },
    scaleIn: { opacity: 0, scale: 0.975 },
    tiltUp: {
        opacity: 0,
        y: 26,
        rotateX: 11,
        transformPerspective: 1100,
    },
};

export const MOTION_PRESET_VISIBLE = {
    opacity: 1,
    y: 0,
    scale: 1,
    rotateX: 0,
};

export const MOTION_EASE_EDITORIAL = MOTION_EASE.editorial;
