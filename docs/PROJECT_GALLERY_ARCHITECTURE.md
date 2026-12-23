# Project Gallery & Accessible Lightbox Architecture

**Components:** `resources/js/components/public/portfolio/ProjectGallery.tsx`, `resources/js/components/public/portfolio/ProjectLightbox.tsx`, `resources/js/hooks/public/use-focus-trap.ts`

---

## 1. Aspect-Ratio & Artwork Integrity
- `PublicPortfolioResolver::collectProjectGallery()` collects deduplicated assets across project `gallery`, `artwork`, `press`, and published `caseStudy` media collections.
- Portrait media (`aspect_ratio < 1.1`), artwork collections, and sections configured with `image_fit = 'contain'` automatically set `fit = 'contain'`, preventing cropping of logos, posters, typography sheets, or packaging deliverables.
- Grid tiles lazy-load responsive WebP thumbnails (`loading="lazy"`); higher-resolution `variants.hero` assets are requested in `ProjectLightbox` only when a visitor opens a frame.

---

## 2. Accessible Lightbox & Focus Trap Behavior
- Trigger buttons open `ProjectLightbox` (`role="dialog"`, `aria-modal="true"`).
- **Keyboard & Touch Support:** Supports `ArrowLeft` / `ArrowRight` navigation, on-screen Previous/Next controls, touch swipe gestures, `01 / N` counter, captions, credits, and `Escape` dismissal.
- **Stable Focus Restoration (`useFocusTrap.ts`):** `useFocusTrap` retains `onClose` via `useRef` so changing `activeIndex` inside the lightbox (e.g., clicking `Next`) does not tear down the effect or lose the original gallery trigger reference. Pressing `Escape` or clicking close reliably restores keyboard focus to the triggering gallery item and unlocks `document.body.style.overflow`.
