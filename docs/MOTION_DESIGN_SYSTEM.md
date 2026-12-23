# Visual Vibe Media — Cinematic Motion Design System & GSAP Architecture

**Phase:** `09Q`  
**Status:** Implemented and Verified  
**Entry Compatibility Barrel:** [`resources/js/lib/public/motion.ts`](../resources/js/lib/public/motion.ts)  

---

## 1. Dual-Engine Motion Architecture

The public website separates **UI/component motion** from **scroll-choreographed cinematic scenes**:

| Concern | Engine / Primitive | Location | Initial Critical Path Impact |
| --- | --- | --- | --- |
| Navigation panels, accordion, mobile drawer, lightweight reveals, route transitions | `motion/react` with `<LazyMotion features={domAnimation}>` + `<MotionConfig reducedMotion="user">` + `m.*` | `resources/js/app.tsx`, `resources/js/components/public/motion/scroll-reveal.tsx`, `page-transition.tsx`, `mobile-nav-drawer.tsx`, `public-header.tsx` | Minimal (`~34.8 KB` raw shared chunk, no `drag`/`layout` feature bloat) |
| Editorial image clipping (`mask-up`, `mask-left`, `scale-settle`, `opacity`), desktop subtle image parallax, scroll typography cadence, numeric counters, process & film lifecycle connectors | Dynamic-imported `gsap` (`gsap/dist/ScrollTrigger`) via `loadGsap()` & `useCinematicScene()` | `resources/js/lib/motion/gsap.ts`, `resources/js/hooks/use-cinematic-scene.ts` | **`0 KB` synchronous** (loaded asynchronously post-mount only when needed and skipped entirely if `prefers-reduced-motion: reduce`) |

---

## 2. Centralized Motion Modules

- **Easings** ([`resources/js/lib/motion/easing.ts`](../resources/js/lib/motion/easing.ts)): Editorial cubic-bezier `[0.22, 1, 0.36, 1]` and matching GSAP `power3.out` (`GSAP_EASE.editorial`) + linear scrub ease (`none`).
- **Breakpoints** ([`resources/js/lib/motion/breakpoints.ts`](../resources/js/lib/motion/breakpoints.ts)): `desktop` (`>= 64rem`), `tablet` (`48rem..63.99rem`), `mobile` (`< 48rem`), and `reducedMotion` (`(prefers-reduced-motion: reduce)`).
- **Reduced Motion** ([`resources/js/lib/motion/reduced-motion.ts`](../resources/js/lib/motion/reduced-motion.ts)): SSR-safe `isReducedMotionPreferred()` and live `subscribeReducedMotion(...)` helper.
- **Tokens** ([`resources/js/lib/motion/tokens.ts`](../resources/js/lib/motion/tokens.ts)): `MOTION_DURATIONS`, `MOTION_DISTANCES` (capped at `18px` desktop / `10px` mobile), `MOTION_STAGGER` (`maxCumulativeDelay: 0.24`), and `SCROLL_TRIGGER_DEFAULTS` (`start: 'top 86%'`).
- **Async GSAP Loader** ([`resources/js/lib/motion/gsap.ts`](../resources/js/lib/motion/gsap.ts)): Singleton `loadGsap()` dynamically imports `gsap` and `gsap/dist/ScrollTrigger`, calls `ScrollTrigger.config({ ignoreMobileResize: true })` once, and caches instances on `window`.
- **ScrollTrigger Lifecycle** ([`resources/js/lib/motion/scroll-trigger.ts`](../resources/js/lib/motion/scroll-trigger.ts)): Debounced `scheduleScrollTriggerRefresh()` (active only once GSAP is loaded), cancellation helper, and `getActiveScrollTriggerCount()`.

---

## 3. React Hooks & Public Motion Components

- **`useCinematicScene(scope, scene, deps)`** ([`resources/js/hooks/use-cinematic-scene.ts`](../resources/js/hooks/use-cinematic-scene.ts)): Registers `gsap.matchMedia(scope.current)` post-mount, skips loading GSAP under `prefers-reduced-motion`, and guarantees `media.revert()` cleanup on component unmount or Inertia route transition.
- **Inertia Sync**: [`use-page-transition.ts`](../resources/js/hooks/motion/use-page-transition.ts) hooks into `router.on('start' | 'finish')` to show a non-blocking hairline progress cue via [`PageTransition`](../resources/js/components/public/motion/page-transition.tsx) and triggers `scheduleScrollTriggerRefresh()` after route swaps settle cleanly.
- **Public Primitives** under `resources/js/components/public/motion/`:
  - `ScrollReveal` (with `Reveal` compatibility alias) — refactored onto lightweight `m.div` / `m.article` / `m.li`.
  - `ImageReveal` — compositor-safe image reveal (`mask-up`, `scale-settle`, `mask-left`, `opacity`) keeping initial viewport imagery visible (`rect.top <= window.innerHeight * 0.92` bypass).
  - `ParallaxMedia` — strictly desktop-only (`>= 64rem`), container-clipped subtle `percent` depth motion (`0` mobile scrub triggers).
  - `CinematicHeading` — below-the-fold heading cadence without duplicating accessible DOM text nodes.
  - `AnimatedCounter` — accessible `aria-label={value}` numeric progression strictly for verified metrics (`StatisticsBand` / `ProjectResults`).
  - `StaggerGroup` & `StaggerItem` — bounded card stagger intervals across `HomeServices`, `HomeIndustries`, `HomeSelectedWork`, and `HomeFilmPromotions`.
- **Workflow Sequences**: [`process-steps.tsx`](../resources/js/components/public/content/process-steps.tsx) and [`FilmLifecycleOverview.tsx`](../resources/js/components/public/film-promotions/FilmLifecycleOverview.tsx) animate desktop horizontal step hairlines cleanly via component-scoped GSAP `ScrollTrigger`.

---

## 4. Reduced Motion & Progressive Rendering Guarantees

- **Zero Blank SSR Overlays**: All public SSR HTML renders directly visible with zero fullscreen preloaders.
- **Scoped CSS Reduced-Motion Rules** ([`resources/css/app.css`](../resources/css/app.css)): `@media (prefers-reduced-motion: reduce)` targets smooth scrolling, hero fade/progress animations, `[data-cinematic-scene] [data-motion-animate]`, and parallax transforms without suppressing non-spatial button/link color feedback.
- **Confirmed in Live Chrome Emulation**: With `prefers-reduced-motion: reduce` active, `h1Opacity` remained `"1"` and minimum section `opacity` across `main section` measured `1` with zero errors.
