import { MOTION_BREAKPOINTS } from './breakpoints';
import { GSAP_EASE, MOTION_EASE } from './easing';
import {
    MOTION_DISTANCES,
    MOTION_DURATIONS,
    MOTION_STAGGER,
    SCROLL_TRIGGER_DEFAULTS,
} from './tokens';

export const MOTION_CONFIG = {
    durations: MOTION_DURATIONS,
    stagger: MOTION_STAGGER,
    distances: MOTION_DISTANCES,
    eases: MOTION_EASE,
    gsapEases: GSAP_EASE,
    breakpoints: MOTION_BREAKPOINTS,
    scrollTrigger: SCROLL_TRIGGER_DEFAULTS,
    parallaxEnabledOnMobile: false,
} as const;
