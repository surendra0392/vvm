export const MOTION_BREAKPOINTS = {
    desktop: '(min-width: 64rem)',
    tablet: '(min-width: 48rem) and (width < 64rem)',
    mobile: '(width < 48rem)',
    reducedMotion: '(prefers-reduced-motion: reduce)',
} as const;

export type MotionDeviceProfile = 'desktop' | 'tablet' | 'mobile';
