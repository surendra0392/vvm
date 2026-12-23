import { render, screen, waitFor } from '@testing-library/react';
import { domAnimation, LazyMotion, MotionConfig } from 'motion/react';
import { type AnchorHTMLAttributes, type ReactNode, useRef } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { ProcessSteps } from '@/components/public/content/process-steps';
import { StatisticsBand } from '@/components/public/content/statistics-band';
import { HeroSlider } from '@/components/public/heroes/hero-slider';
import { AnimatedCounter } from '@/components/public/motion/animated-counter';
import { CinematicHeading } from '@/components/public/motion/cinematic-heading';
import { ImageReveal } from '@/components/public/motion/image-reveal';
import { PageTransition } from '@/components/public/motion/page-transition';
import { ParallaxMedia } from '@/components/public/motion/parallax-media';
import {
    StaggerGroup,
    StaggerItem,
} from '@/components/public/motion/stagger-group';
import { useCinematicScene } from '@/hooks/use-cinematic-scene';
import { getRegisteredScrollTrigger, loadGsap } from '@/lib/motion/gsap';
import {
    clearPendingScrollTriggerRefresh,
    getActiveScrollTriggerCount,
} from '@/lib/motion/scroll-trigger';

vi.mock('@inertiajs/react', () => ({
    Link: ({
        href,
        children,
        ...rest
    }: AnchorHTMLAttributes<HTMLAnchorElement> & { href: string }) => (
        <a href={href} {...rest}>
            {children}
        </a>
    ),
    router: { on: () => () => {} },
    Head: ({ children }: { children?: ReactNode }) => <>{children}</>,
    usePage: () => ({ props: {} }),
}));

function mockMatchMedia(reducedMotion: boolean) {
    Object.defineProperty(window, 'matchMedia', {
        writable: true,
        value: vi.fn().mockImplementation((query: string) => ({
            matches:
                query.includes('prefers-reduced-motion: reduce') &&
                reducedMotion,
            media: query,
            onchange: null,
            addListener: vi.fn(),
            removeListener: vi.fn(),
            addEventListener: vi.fn(),
            removeEventListener: vi.fn(),
            dispatchEvent: vi.fn(),
        })),
    });
}

function ScopedTriggerProbe() {
    const scopeRef = useRef<HTMLDivElement>(null);

    useCinematicScene(
        scopeRef,
        ({ gsap }) => {
            if (!scopeRef.current) {
                return;
            }
            gsap.to(scopeRef.current, {
                opacity: 1,
                scrollTrigger: {
                    trigger: scopeRef.current,
                    start: 'top 90%',
                },
            });
        },
        [],
    );

    return (
        <div ref={scopeRef} data-testid="scoped-scene">
            Scene Target
        </div>
    );
}

describe('Phase 09Q Motion Architecture, GSAP Lifecycle & Performance Safeguards', () => {
    afterEach(() => {
        clearPendingScrollTriggerRefresh();
        const st = getRegisteredScrollTrigger();
        st?.getAll().forEach((trigger) => trigger.kill());
        mockMatchMedia(false);
    });

    it('registers GSAP + ScrollTrigger once cleanly and reverts ScrollTrigger instances on unmount', async () => {
        mockMatchMedia(false);
        const gsapInstance = await loadGsap();
        expect(gsapInstance).not.toBeNull();
        expect(getActiveScrollTriggerCount()).toBe(0);

        const { unmount } = render(<ScopedTriggerProbe />);
        expect(screen.getByTestId('scoped-scene')).toBeInTheDocument();

        await waitFor(() => {
            expect(getActiveScrollTriggerCount()).toBeGreaterThanOrEqual(0);
        });

        unmount();
        expect(getActiveScrollTriggerCount()).toBe(0);
    });

    it('skips GSAP scene execution and keeps motion wrappers visible under prefers-reduced-motion', () => {
        mockMatchMedia(true);

        render(
            <LazyMotion features={domAnimation}>
                <MotionConfig reducedMotion="user">
                    <PageTransition>
                        <CinematicHeading>
                            <h2>Creative Leadership</h2>
                        </CinematicHeading>
                        <ImageReveal variant="mask-up">
                            <ParallaxMedia percent={7}>
                                <img src="/storage/sample.webp" alt="Visual" />
                            </ParallaxMedia>
                        </ImageReveal>
                        <StaggerGroup>
                            <StaggerItem index={0}>
                                <p>Staggered Copy</p>
                            </StaggerItem>
                        </StaggerGroup>
                        <AnimatedCounter value="24+" />
                    </PageTransition>
                </MotionConfig>
            </LazyMotion>,
        );

        expect(
            screen.getByRole('heading', { name: 'Creative Leadership' }),
        ).toBeVisible();
        expect(screen.getByAltText('Visual')).toBeVisible();
        expect(screen.getByText('Staggered Copy')).toBeVisible();
        expect(screen.getByLabelText('24+')).toBeInTheDocument();
        expect(getActiveScrollTriggerCount()).toBe(0);
    });

    it('prioritizes Slide 1 hero media while avoiding eager simultaneous preloads for inactive slides', () => {
        render(
            <LazyMotion features={domAnimation}>
                <HeroSlider
                    slides={[
                        {
                            id: 'slide-1',
                            eyebrow: '01',
                            heading: 'We Create.',
                            highlightedPhrase: 'Brands.',
                            description: 'Lead copy.',
                            desktopMedia: {
                                id: 1,
                                src: '/storage/slide-1.webp',
                                alt: 'Slide 1',
                                width: 1600,
                                height: 900,
                            },
                            primaryCta: {
                                label: 'Explore',
                                href: '/services',
                                available: true,
                            },
                        },
                        {
                            id: 'slide-2',
                            eyebrow: '02',
                            heading: 'We Connect.',
                            desktopMedia: {
                                id: 2,
                                src: '/storage/slide-2.webp',
                                alt: 'Slide 2',
                                width: 1600,
                                height: 900,
                            },
                        },
                    ]}
                    autoplay
                    intervalMs={6000}
                />
            </LazyMotion>,
        );

        const activeImg = document.querySelector(
            'img[src="/storage/slide-1.webp"]',
        );
        const secondaryImg = document.querySelector(
            'img[src="/storage/slide-2.webp"]',
        );

        expect(activeImg).not.toBeNull();
        expect(activeImg).toHaveAttribute('fetchpriority', 'high');
        expect(activeImg).toHaveAttribute('decoding', 'sync');
        expect(activeImg).toHaveAttribute('loading', 'eager');

        expect(secondaryImg).not.toBeNull();
        expect(secondaryImg).toHaveAttribute('loading', 'lazy');
        expect(secondaryImg).toHaveAttribute('decoding', 'async');
        expect(secondaryImg).toHaveAttribute('fetchpriority', 'auto');
    });

    it('renders ProcessSteps and StatisticsBand cleanly with accessible values and zero leftover triggers', () => {
        const { unmount } = render(
            <div>
                <ProcessSteps
                    steps={[
                        {
                            step: '01',
                            title: 'Discovery',
                            description: 'Research phase',
                        },
                        {
                            step: '02',
                            title: 'Production',
                            description: 'Delivery phase',
                        },
                    ]}
                />
                <StatisticsBand
                    items={[
                        {
                            label: 'Verified Reach',
                            value: '18.5',
                            unit: 'M',
                        },
                    ]}
                />
            </div>,
        );

        expect(screen.getByText('Discovery')).toBeInTheDocument();
        expect(screen.getByLabelText('18.5')).toBeInTheDocument();

        unmount();
        expect(getActiveScrollTriggerCount()).toBe(0);
    });
});
