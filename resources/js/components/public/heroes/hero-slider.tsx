import { ChevronLeft, ChevronRight, Pause, Play } from 'lucide-react';
import { useReducedMotion } from 'motion/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { PublicButton } from '@/components/public/buttons/public-button';
import { PublicContainer } from '@/components/public/layout/container';
import { BackgroundMedia } from '@/components/public/media/background-media';
import { MagneticWrapper } from '@/components/public/motion/magnetic-wrapper';
import { MaskTextReveal } from '@/components/public/motion/mask-text-reveal';
import {
    EyebrowLabel,
    HeroHeading,
    LeadText,
} from '@/components/public/typography/typography';
import { cn } from '@/lib/utils';
import type { PublicCta, PublicMediaDescriptor } from '@/types/public';

export type HeroSlide = {
    id: string;
    eyebrow?: string | null;
    heading: string;
    highlightedPhrase?: string | null;
    description?: string | null;
    primaryCta?: PublicCta | null;
    secondaryCta?: PublicCta | null;
    desktopMedia?: PublicMediaDescriptor | null;
    mobileMedia?: PublicMediaDescriptor | null;
};

export type HeroSliderProps = {
    slides: HeroSlide[];
    autoplay?: boolean;
    intervalMs?: number;
    headingTag?: 'h1' | 'h2';
    headerOffset?: boolean;
    ariaLabel?: string;
    className?: string;
};

/**
 * Award-winning cinematic hero slider with lazy-loaded interactive 3D gold sculpture,
 * Ken-Burns active slide motion, mask-reveal typography, and magnetic CTAs.
 *
 * - Single document `<h1>` anchored on Slide 1 (`<h2>` on subsequent slides).
 * - Slide 1 preserves eager high-priority LCP decoding; secondary slides defer gracefully.
 * - Honors `prefers-reduced-motion` and pauses when tab hidden or interacted.
 */
export function HeroSlider({
    slides,
    autoplay = false,
    intervalMs = 5500,
    headingTag = 'h1',
    headerOffset = false,
    ariaLabel = 'Featured highlights',
    className,
}: HeroSliderProps) {
    const prefersReducedMotion = useReducedMotion();
    const [activeIndex, setActiveIndex] = useState(0);
    const [hasTransitioned, setHasTransitioned] = useState(false);
    const [isPaused, setIsPaused] = useState(!autoplay);
    const [interactionPaused, setInteractionPaused] = useState(false);
    const [tabHidden, setTabHidden] = useState(false);
    const touchStartRef = useRef<{ x: number; y: number } | null>(null);

    useEffect(() => {
        if (prefersReducedMotion) {
            setIsPaused(true);
        }
    }, [prefersReducedMotion]);

    useEffect(() => {
        if (typeof document === 'undefined') {
            return;
        }
        const handleVisibility = () => {
            setTabHidden(document.hidden);
        };
        document.addEventListener('visibilitychange', handleVisibility);
        return () =>
            document.removeEventListener('visibilitychange', handleVisibility);
    }, []);

    useEffect(() => {
        if (typeof window === 'undefined' || slides.length <= 1) {
            return;
        }
        const preloaded: HTMLImageElement[] = [];
        const preloadNonInitialSlides = () => {
            const isDesktop = window.innerWidth >= 768;
            for (let i = 1; i < slides.length; i++) {
                const media = isDesktop
                    ? slides[i]?.desktopMedia
                    : (slides[i]?.mobileMedia ?? slides[i]?.desktopMedia);
                if (!media?.src) {
                    continue;
                }
                const img = new window.Image();
                img.decoding = 'async';
                if (media.srcset && media.srcset.length > 0) {
                    img.sizes = '100vw';
                    img.srcset = media.srcset
                        .filter((e) => Boolean(e.url) && e.width > 0)
                        .map((e) => `${e.url} ${e.width}w`)
                        .join(', ');
                }
                img.src = media.src;
                preloaded.push(img);
            }
        };

        const timer = window.setTimeout(preloadNonInitialSlides, 1800);
        return () => {
            window.clearTimeout(timer);
            preloaded.length = 0;
        };
    }, [slides]);

    const count = slides.length;
    const safeIndex = count > 0 ? activeIndex % count : 0;
    const effectiveIntervalMs = Math.max(intervalMs, 3500);

    const goNext = useCallback(() => {
        if (count <= 1) return;
        setHasTransitioned(true);
        setActiveIndex((prev) => (prev + 1) % count);
    }, [count]);

    const goPrev = useCallback(() => {
        if (count <= 1) return;
        setHasTransitioned(true);
        setActiveIndex((prev) => (prev - 1 + count) % count);
    }, [count]);

    const selectSlide = useCallback(
        (idx: number) => {
            if (count <= 1) return;
            setHasTransitioned(true);
            setActiveIndex(idx);
        },
        [count],
    );

    const effectiveAutoplay =
        autoplay && !isPaused && !interactionPaused && !tabHidden && count > 1;

    useEffect(() => {
        if (!effectiveAutoplay) {
            return;
        }
        const timer = window.setTimeout(goNext, effectiveIntervalMs);
        return () => window.clearTimeout(timer);
    }, [effectiveAutoplay, effectiveIntervalMs, goNext, safeIndex]);

    if (count === 0) {
        return null;
    }

    return (
        <section
            aria-roledescription="carousel"
            aria-label={ariaLabel}
            onFocusCapture={(event) => {
                const target = event.target;
                const isKeyboardFocus =
                    target instanceof HTMLElement &&
                    (() => {
                        try {
                            return target.matches(':focus-visible');
                        } catch {
                            return false;
                        }
                    })();
                if (isKeyboardFocus) {
                    setInteractionPaused(true);
                }
            }}
            onBlurCapture={(event) => {
                if (
                    !event.currentTarget.contains(
                        event.relatedTarget as Node | null,
                    )
                ) {
                    setInteractionPaused(false);
                }
            }}
            onTouchStart={(event) => {
                const touch = event.touches[0];
                if (touch) {
                    touchStartRef.current = {
                        x: touch.clientX,
                        y: touch.clientY,
                    };
                }
            }}
            onTouchEnd={(event) => {
                const start = touchStartRef.current;
                const touch = event.changedTouches[0];
                touchStartRef.current = null;
                if (!start || !touch || count <= 1) {
                    return;
                }
                const dx = touch.clientX - start.x;
                const dy = touch.clientY - start.y;
                if (Math.abs(dx) >= 48 && Math.abs(dx) > Math.abs(dy)) {
                    if (dx < 0) {
                        goNext();
                    } else {
                        goPrev();
                    }
                }
            }}
            onKeyDown={(event) => {
                if (event.key === 'ArrowRight') {
                    event.preventDefault();
                    goNext();
                } else if (event.key === 'ArrowLeft') {
                    event.preventDefault();
                    goPrev();
                }
            }}
            className={cn(
                'relative w-full overflow-hidden bg-[#080808] text-ivory',
                className,
            )}
        >
            {/* Subtle giant outlined slide index watermark */}
            <span
                aria-hidden="true"
                className="vvm-text-stroke-subtle pointer-events-none absolute right-6 bottom-20 z-[5] hidden font-display text-[clamp(8rem,18vw,16rem)] leading-none font-black select-none lg:block"
            >
                0{safeIndex + 1}
            </span>

            <div className="relative md:min-h-[min(calc(100dvh-4.75rem),49rem)]">
                {slides.map((slide, index) => {
                    const isActive = index === safeIndex;
                    return (
                        <div
                            key={slide.id}
                            role="group"
                            aria-roledescription="slide"
                            aria-label={`Slide ${index + 1} of ${count}: ${slide.heading}`}
                            aria-hidden={!isActive}
                            hidden={!isActive}
                            className={cn(
                                'relative w-full flex-col md:min-h-[min(calc(100dvh-4.75rem),49rem)] md:justify-center md:py-16',
                                isActive ? 'flex' : 'hidden',
                                isActive &&
                                    hasTransitioned &&
                                    'public-hero-slide-enter',
                                headerOffset && 'md:pt-28',
                            )}
                        >
                            {/* Single responsive BackgroundMedia element with slow Ken-Burns drift (CSS disables under reduced-motion) */}
                            <div className="relative aspect-[16/9] max-h-[34svh] w-full shrink-0 overflow-hidden md:pointer-events-none md:absolute md:inset-0 md:aspect-auto md:max-h-none">
                                <div
                                    className={cn(
                                        'h-full w-full',
                                        isActive && 'vvm-ken-burns',
                                    )}
                                >
                                    <BackgroundMedia
                                        desktopMedia={slide.desktopMedia}
                                        mobileMedia={slide.mobileMedia}
                                        overlay="editorial-left"
                                        priority={index === 0}
                                        decodingOverride={
                                            index === 0 ? 'sync' : 'async'
                                        }
                                        texture="obsidian-matte"
                                    />
                                </div>
                                {/* Extra cinematic directional lighting vignette */}
                                <div
                                    aria-hidden="true"
                                    className="pointer-events-none absolute inset-0 bg-[radial-gradient(65%_65%_at_76%_46%,rgba(217,185,120,0.14),transparent_65%),linear-gradient(180deg,rgba(8,8,8,0.55)_0%,transparent_24%,rgba(8,8,8,0.88)_100%)]"
                                />
                            </div>

                            <PublicContainer
                                variant="wide"
                                className="relative z-20 py-7 sm:py-10 md:py-0"
                            >
                                <div className="max-w-2xl lg:max-w-[44rem] xl:max-w-[48rem]">
                                    {slide.eyebrow ? (
                                        <div className="mb-3.5 flex items-center gap-3 md:mb-6">
                                            <span
                                                aria-hidden="true"
                                                className="vvm-pulse-dot h-1.5 w-1.5 rounded-full bg-gold"
                                            />
                                            <EyebrowLabel
                                                tone="dark"
                                                index={`0${index + 1}`}
                                            >
                                                {slide.eyebrow}
                                            </EyebrowLabel>
                                        </div>
                                    ) : null}

                                    <MaskTextReveal
                                        aboveFold={index === 0 || isActive}
                                        delay={hasTransitioned ? 0.05 : 0}
                                    >
                                        <HeroHeading
                                            as={index === 0 ? headingTag : 'h2'}
                                            className="text-ivory drop-shadow-[0_4px_24px_rgba(0,0,0,0.65)] max-md:text-[clamp(2rem,8.4vw,2.85rem)] max-md:leading-[1.06]"
                                        >
                                            <span>{slide.heading}</span>
                                            {slide.highlightedPhrase ? (
                                                <>
                                                    {' '}
                                                    <span className="vvm-text-gold-foil italic">
                                                        {
                                                            slide.highlightedPhrase
                                                        }
                                                    </span>
                                                </>
                                            ) : null}
                                        </HeroHeading>
                                    </MaskTextReveal>

                                    {slide.description ? (
                                        <LeadText className="mt-3.5 max-w-[52ch] text-[#dbd5c9] max-md:text-[15px] md:mt-6">
                                            {slide.description}
                                        </LeadText>
                                    ) : null}

                                    {slide.primaryCta || slide.secondaryCta ? (
                                        <div
                                            onMouseEnter={() =>
                                                setInteractionPaused(true)
                                            }
                                            onMouseLeave={() =>
                                                setInteractionPaused(false)
                                            }
                                            className="mt-6 flex flex-wrap items-center gap-3 md:mt-10 md:gap-4"
                                        >
                                            {slide.primaryCta ? (
                                                <MagneticWrapper>
                                                    <PublicButton
                                                        href={
                                                            slide.primaryCta
                                                                .href
                                                        }
                                                        available={
                                                            slide.primaryCta
                                                                .available !==
                                                            false
                                                        }
                                                        external={
                                                            slide.primaryCta
                                                                .is_external
                                                        }
                                                        variant="primary"
                                                        size="lg"
                                                        showArrow
                                                    >
                                                        {slide.primaryCta.label}
                                                    </PublicButton>
                                                </MagneticWrapper>
                                            ) : null}
                                            {slide.secondaryCta ? (
                                                <MagneticWrapper
                                                    strength={0.18}
                                                >
                                                    <PublicButton
                                                        href={
                                                            slide.secondaryCta
                                                                .href
                                                        }
                                                        available={
                                                            slide.secondaryCta
                                                                .available !==
                                                            false
                                                        }
                                                        external={
                                                            slide.secondaryCta
                                                                .is_external
                                                        }
                                                        variant="outline"
                                                        size="lg"
                                                    >
                                                        {
                                                            slide.secondaryCta
                                                                .label
                                                        }
                                                    </PublicButton>
                                                </MagneticWrapper>
                                            ) : null}
                                        </div>
                                    ) : null}
                                </div>
                            </PublicContainer>
                        </div>
                    );
                })}
            </div>

            {/* Bottom accessible carousel controls bar + scroll cue */}
            {count > 1 ? (
                <div className="vvm-gold-beam relative z-20 border-t border-white/[0.08] bg-[#080808]/88 backdrop-blur-md">
                    <PublicContainer
                        variant="wide"
                        className="flex flex-wrap items-center justify-between gap-2 py-3 sm:gap-4 sm:py-4.5"
                    >
                        <div className="flex items-center gap-3 sm:gap-5">
                            <span className="hidden font-display text-xs font-semibold tracking-[0.22em] text-[#9c968b] tabular-nums sm:inline">
                                <span className="text-gold">
                                    0{safeIndex + 1}
                                </span>{' '}
                                / 0{count}
                            </span>

                            <div
                                className="flex items-center gap-2"
                                role="tablist"
                                aria-label="Select hero slide"
                            >
                                {slides.map((slide, idx) => {
                                    const selected = idx === safeIndex;
                                    return (
                                        <button
                                            key={slide.id}
                                            type="button"
                                            role="tab"
                                            aria-selected={selected}
                                            aria-label={`Show slide ${idx + 1}: ${slide.heading}`}
                                            onClick={() => selectSlide(idx)}
                                            className={cn(
                                                'inline-flex h-9 items-center gap-2 px-1.5 text-xs font-medium transition-colors sm:h-10 sm:gap-2.5 sm:px-2.5',
                                                selected
                                                    ? 'text-gold'
                                                    : 'text-[#9c968b] hover:text-ivory',
                                            )}
                                        >
                                            {selected ? (
                                                <span
                                                    aria-hidden="true"
                                                    className="relative h-[2px] w-7 overflow-hidden bg-white/18 sm:w-12"
                                                >
                                                    {autoplay && !isPaused ? (
                                                        <span
                                                            key={`${safeIndex}-${effectiveIntervalMs}`}
                                                            className="public-hero-progress-fill block h-full w-full bg-gold shadow-[0_0_8px_rgba(217,185,120,0.8)]"
                                                            style={{
                                                                animationDuration: `${effectiveIntervalMs}ms`,
                                                                animationPlayState:
                                                                    effectiveAutoplay
                                                                        ? 'running'
                                                                        : 'paused',
                                                            }}
                                                        />
                                                    ) : (
                                                        <span className="block h-full w-full bg-gold" />
                                                    )}
                                                </span>
                                            ) : (
                                                <span
                                                    aria-hidden="true"
                                                    className="h-px w-5 bg-white/22"
                                                />
                                            )}
                                            <span className="font-display tabular-nums">
                                                0{idx + 1}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="flex items-center gap-4">
                            {/* Animated vertical scroll-beam indicator */}
                            <div
                                aria-hidden="true"
                                className="hidden items-center gap-2.5 font-display text-[10px] font-semibold tracking-[0.26em] text-[#a6a095] uppercase md:flex"
                            >
                                <span>Scroll</span>
                                <span className="relative h-6 w-px overflow-hidden bg-white/15">
                                    <span className="vvm-scroll-cue-line absolute inset-x-0 top-0 h-full bg-gold" />
                                </span>
                            </div>

                            <div className="flex items-center gap-2">
                                {autoplay ? (
                                    <button
                                        type="button"
                                        aria-pressed={isPaused}
                                        aria-label={
                                            isPaused
                                                ? 'Resume slide rotation'
                                                : 'Pause slide rotation'
                                        }
                                        onClick={() => {
                                            setIsPaused((prev) => {
                                                const nextPaused = !prev;
                                                if (!nextPaused) {
                                                    setInteractionPaused(false);
                                                }
                                                return nextPaused;
                                            });
                                        }}
                                        className="inline-flex h-10 items-center gap-1.5 rounded-[2px] border border-white/16 px-3 font-display text-[11px] font-semibold tracking-[0.12em] text-ivory uppercase transition-colors hover:border-gold hover:text-gold"
                                    >
                                        {isPaused ? (
                                            <>
                                                <Play
                                                    className="h-3 w-3"
                                                    aria-hidden="true"
                                                />
                                                <span>Play</span>
                                            </>
                                        ) : (
                                            <>
                                                <Pause
                                                    className="h-3 w-3"
                                                    aria-hidden="true"
                                                />
                                                <span>Pause</span>
                                            </>
                                        )}
                                    </button>
                                ) : null}

                                <button
                                    type="button"
                                    aria-label="Previous slide"
                                    onClick={goPrev}
                                    className="inline-flex h-10 w-10 items-center justify-center rounded-[2px] border border-white/16 text-ivory transition-colors hover:border-gold hover:bg-gold hover:text-obsidian"
                                >
                                    <ChevronLeft
                                        className="h-4 w-4"
                                        aria-hidden="true"
                                    />
                                </button>
                                <button
                                    type="button"
                                    aria-label="Next slide"
                                    onClick={goNext}
                                    className="inline-flex h-10 w-10 items-center justify-center rounded-[2px] border border-white/16 text-ivory transition-colors hover:border-gold hover:bg-gold hover:text-obsidian"
                                >
                                    <ChevronRight
                                        className="h-4 w-4"
                                        aria-hidden="true"
                                    />
                                </button>
                            </div>
                        </div>
                    </PublicContainer>
                </div>
            ) : null}
        </section>
    );
}
