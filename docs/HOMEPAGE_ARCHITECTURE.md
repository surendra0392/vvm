# Phase 09K — Homepage Architecture, Section Rhythm, Motion & Performance Report

## 1. Architecture Overview
The Visual Vibe Media public homepage (`GET /`) is an Inertia.js + React 19 + TypeScript monolith entry built directly atop the Phase 09E.1 published revision snapshot engine and Phase 09J public design system:

- **Controller:** `App\Http\Controllers\Public\HomeController`
- **Resolver:** `App\Services\PublicContent\PublicHomepageResolver` (backed by `PublicContentResolver`, `ContentGraphService`, `MediaService`, `RichTextSanitizer`)
- **Frontend Entry:** `resources/js/pages/public/home.tsx` wrapped globally by `PublicLayout` (`resources/js/layouts/public/public-layout.tsx`)
- **Modular Orchestrator:** `resources/js/components/public/home/HomeComposition.tsx`
- **Dedicated Section Modules (`resources/js/components/public/home/`):**
  1. `HomeHero.tsx` (Hero Slider / single-slide fallback)
  2. `HomeIntroduction.tsx` (Who We Are)
  3. `HomeBusinessVerticals.tsx` (Three Disciplines showcase)
  4. `HomeServices.tsx` (Full 9-service catalog grid)
  5. `HomeSelectedWork.tsx` (Genuine public non-demo Portfolio grid, omits cleanly when empty)
  6. `HomeFilmPromotions.tsx` (Film & Entertainment release lifecycle spotlight + optional eligible film campaigns)
  7. `HomeIndustries.tsx` (Full 6-industry sector grid)
  8. `HomeProcess.tsx` (5-step agency workflow)
  9. `HomeDifferentiators.tsx` (6-point Why Choose Us asymmetric editorial section)
  10. `HomeSocialProof.tsx` (Approved clients, partners, and testimonials; omits cleanly when empty)
  11. `HomeProjectEnquiry.tsx` (Final Project Enquiry Champagne CTA)
- **Unknown / Custom Sections:** Any administrator-added custom section types delegate cleanly to `CmsSectionRenderer`.

---

## 2. Visual Rhythm & Section Sequence

| Order | `section_key` | `section_type` | Surface Theme | Composition Pattern | Empty/Optional Rule |
| ---: | --- | --- | --- | --- | --- |
| 01 | `hero-slider` | `hero` | Obsidian (`dark`) | Full-bleed widescreen 3-slide carousel (`md+`) / stacked cinema frame (`< md`) | Required for full homepage |
| 02 | `who-we-are` | `introduction` | Ivory (`light`) | 12-col asymmetric editorial + Obsidian manifesto fallback until `08B` candidate chosen | Always shown when enabled |
| 03 | `business-verticals` | `business_verticals` | Graphite (`graphite`) | 3 editorial vertical panels with dynamic service tags & CTAs | Omits if 0 items |
| 04 | `our-services` | `services_grid` | Ivory (`light`) | Split heading + 3-col `ServiceCard` (`image-led`) grid for all 9 services | Omits if 0 published services |
| 05 | `selected-work` | `portfolio_showcase` | Obsidian (`dark`) | Split heading + 2-col `PortfolioCard` showcase | **Omits cleanly when `portfolio = []`** |
| 06 | `film-promotions-spotlight` | `film_promotion_lifecycle` | Cinematic Media (`media`) | Full-bleed `08G-01` backdrop + 3 release stage Obsidian cards + optional `FilmCampaignCard` row | Omits stage/campaign subsections if empty |
| 07 | `industries-we-serve` | `industries_grid` | Ivory (`light`) | Split heading + 3-col `IndustryCard` (`overlay`) grid for all 6 sectors | Omits if 0 published industries |
| 08 | `our-process` | `working_process` | Graphite (`graphite`) | 5-step connected `ProcessSteps` rail | Omits if 0 steps |
| 09 | `why-choose-us` | `why_choose_us` | Ivory (`light`) | Asymmetric 4/8 split (`SectionHeading` left + 2-col numbered `FeatureGrid` right) | Omits if 0 items |
| 10 | `partnerships-social-proof` | `client_logos` | Ivory (`light`) | `LogoShowcase` + approved `TestimonialCard` grid | **Omits cleanly when all 3 approved collections empty** |
| 11 | `project-enquiry-cta` | `cta` | Champagne (`champagne`) | Split `CtaSection` on Satin Gold gradient texture | Always renders safe `mailto:` or `/contact` CTA |

---

## 3. Header Integration & Responsive Behavior
- **Published Homepage:** `HomeController` returns `headerVariant: 'transparent'`, automatically picked up by `PublicLayout` so `PublicHeader` renders translucent at `y = 0` over the dark hero top edge and transitions to `bg-obsidian/96` on scroll (`useHeaderScroll(28)`).
- **Draft Fallback / Error State:** `HomeController` returns `headerVariant: 'solid'`, keeping the fallback landing cleanly separated.
- **Hero Responsive Design (`HeroSlider`):**
  - `>= 768px` (`md+`): Full-bleed widescreen cinema canvas (`min-h-[min(86svh,52rem)]`) with `md:pt-32` top clearance below the fixed header, `editorial-left` dark gradient scrim (`max-w-[46rem]`), and right-side focal point preserved (`focal_x: 0.72–0.76`).
  - `< 768px`: Single responsive `<BackgroundMedia>` switches via CSS into a `16:10` top image frame fading seamlessly into Obsidian copy below, eliminating cropped head/subject collisions and maintaining `<= 1` `<img>` load per slide.
- **Mobile Eyebrow (`EyebrowLabel`):** `shrink-0 whitespace-nowrap` keeps the `01 /` section index on a single horizontal baseline down to `320px`.

---

## 4. Motion & Reduced-Motion Architecture
- `HeroSlider`:
  - Honors `prefers-reduced-motion` via Motion's `useReducedMotion()` inside a post-mount `useEffect` (preventing SSR React hydration `#418` mismatches).
  - Pauses rotation automatically on hover, focus-within, manual Pause button toggle, or when `document.hidden === true` (`visibilitychange` listener).
  - Supports keyboard arrows (`ArrowLeft` / `ArrowRight`) and horizontal touch swipe (`>= 48px` delta).
  - Anchors ONE document `<h1>` on Slide 1; Slides 2 and 3 render `<h2>` and remain non-focusable (`hidden` + `aria-hidden`) when inactive.
- `ScrollReveal`: progressive-enhancement reveal that stays immediately visible above the fold and respects reduced motion. No heavy GSAP scroll-hijack added during Phase 09K (deferred to Phase 09Q).

---

## 5. Performance & Bundle Separation (`npm run build:ssr`)
Client bundle graph for `resources/js/pages/public/home.tsx` inspected from `public/build/manifest.json`:
- `resources/js/pages/public/home.tsx`: `1.27 KB`
- `_HomeComposition-DJS3-8ZY.js`: `22.85 KB`
- `_scroll-reveal-DbvptDeR.js`: `49.86 KB`
- `_page-head-Dv4gQVwY.js`: `1.53 KB`
- `resources/js/app.tsx`: `543.76 KB`
- **Admin Isolation Verified:** Zero TipTap (`rich-text-editor`), `AdminShell`, `MediaPicker`, or CRM admin chunks are referenced by `public/home`.
- **LCP Media Optimization:** Only Slide 1 renders `loading="eager"` + `fetchPriority="high"`; Slides 2–3 and below-the-fold cards use `loading="lazy"` and Spatie non-upscaled `.webp` `srcset` conversions (`360w`, `960w`, `1600w` / `1448w`). Raw high-res PNG originals are never shipped on public routes.
