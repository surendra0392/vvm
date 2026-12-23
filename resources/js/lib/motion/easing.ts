export const MOTION_EASE = {
    /** Smooth decelerating entrance aligned with editorial typography and imagery */
    editorial: [0.22, 1, 0.36, 1] as const,
    /** Fast standard UI transition curve for buttons, menus and dropdowns */
    standard: [0.25, 0.1, 0.25, 1] as const,
    /** Snappy accelerating curve for exits and dialog dismissals */
    exit: [0.4, 0, 1, 1] as const,
    /** Extended cinematic settle for hero transitions and large masks */
    cinematic: [0.16, 1, 0.3, 1] as const,
} as const;

export const GSAP_EASE = {
    editorial: 'power3.out',
    cinematic: 'expo.out',
    standard: 'power2.out',
    inOut: 'power2.inOut',
    linear: 'none',
} as const;

export const MOTION_EASE_EDITORIAL = MOTION_EASE.editorial;
