# Visual Vibe Media — Public Website Design System (Phase 09J)

**Status:** Implemented and Verified (Phase 09J)  
**Target Next Phase:** Phase 09K (Homepage Composition & Final Hero Integration)  
**Design Tokens & CSS:** [`resources/css/app.css`](../resources/css/app.css)  
**TypeScript Contracts:** [`resources/js/types/public.ts`](../resources/js/types/public.ts), [`resources/js/types/seo.ts`](../resources/js/types/seo.ts)  
**Authoritative Component Reference:** [`docs/PUBLIC_COMPONENT_LIBRARY.md`](PUBLIC_COMPONENT_LIBRARY.md)

---

## 1. Architecture Separation & Boundaries

The public design system lives independently from the Ivory administration workspace (`resources/js/components/admin/**`, `resources/js/layouts/admin/**`) inside:

- `resources/js/components/public/{brand,buttons,cards,content,feedback,forms,heroes,layout,media,motion,navigation,sections,typography}/`
- `resources/js/layouts/public/public-layout.tsx`
- `resources/js/hooks/public/{use-focus-trap.ts,use-header-scroll.ts}`
- `resources/js/lib/public/{icons.tsx,links.ts,motion.ts}`
- Shared SSR-safe primitives: `resources/js/components/shared/{rich-text-renderer.tsx,skip-link.tsx}`

### Public Bundle Isolation
Verified in `public/build/manifest.json`:
- `resources/js/pages/public/home.tsx` bundles `4` chunks totaling **`549.34 KB`** raw (no TipTap editor, no `media-picker`, no `revision-diff-view`, no admin dashboards).
- `resources/js/pages/public/dev/design-system.tsx` bundles `6` chunks totaling **`628.43 KB`** raw (using the `2.79 KB` `RichTextRenderer` AST runtime instead of the `416.92 KB` admin TipTap bundle).
- `resources/css/app.css` compiles to **`97.31 KB`** raw.

---

## 2. Approved Brand Colors & Semantic Surface Tokens

### Master Brand Palette (`:root` in `resources/css/app.css`)
| Brand Token | Hex | CSS Variable | Tailwind v4 Color | Role |
| --- | --- | --- | --- | --- |
| Signature Gold | `#D9B978` | `--brand-gold` | `gold` | Primary accents, active states, primary dark CTA fill |
| Obsidian Black | `#0E0E0E` | `--brand-obsidian` | `obsidian` | Primary dark public background & ink on light/champagne |
| Ivory White | `#FAF8F3` | `--brand-ivory` | `ivory` | Dark-theme primary text & editorial light section surface |
| Graphite | `#242424` | `--brand-graphite` | `graphite` | Elevated dark surfaces & atmospheric gradients |
| Neutral Silver | `#A6A6A6` | `--brand-silver` | `silver` | Secondary supporting copy on Obsidian/Graphite |
| Soft Champagne | `#E9D8B4` | `--brand-champagne` | `champagne` | Warm accent CTA bands & satin highlights |

### Derived Accessible Surface Scopes
- `.theme-public`: Sets default dark Obsidian ground (`#0E0E0E`), Ivory primary ink (`#FAF8F3`), Signature Gold (`#D9B978`) accents with Obsidian ink (`#0E0E0E`) on gold buttons, and `#161616` elevated cards.
- `.public-surface-light`: Light Ivory (`#FAF8F3`) sections with Obsidian (`#0E0E0E`) headings, derived accessible Bronze-Gold `#71511D` links/eyebrows, `#59554D` muted copy, and `#B91C1C`/`#166534` form feedback.
- `.public-surface-champagne`: Champagne Satin (`linear-gradient(105deg, #d9b978 0%, #e9d8b4 48%, #d9b978 100%)`) CTA band pairing strictly Obsidian ink (`#0E0E0E`) and `#3A342A` secondary copy for high WCAG AA contrast.

---

## 3. Fluid Typography & Font Availability

- **Display (`font-display`):** `Montserrat` with `ui-sans-serif, system-ui, sans-serif` fallback.
- **Interface & Body (`font-sans`):** `Poppins` with `ui-sans-serif, system-ui, sans-serif` fallback.
- **Self-Hosted Font File Status:** No licensed `Montserrat` or `Poppins` `.woff2` files were supplied under `public/fonts/`, `resources/fonts/`, or `E:\Visual Vibe Media`. CSS preserves system font fallbacks until licensed `.woff2` files and `@font-face` declarations with `font-display: swap` are installed.
- **Bounded Fluid Scale (`clamp()`):**
  - `.public-type-display`: `clamp(2.375rem, 4.4vw + 1.1rem, 5.75rem)` (`38px–92px`)
  - `.public-type-hero`: `clamp(2.25rem, 3.8vw + 1rem, 4.75rem)` (`36px–76px`)
  - `.public-type-page-title`: `clamp(2.125rem, 3vw + 0.9rem, 4rem)` (`34px–64px`)
  - `.public-type-section`: `clamp(1.75rem, 2.2vw + 0.8rem, 3.25rem)` (`28px–52px`)
  - `.public-type-subsection`: `clamp(1.375rem, 1.25vw + 0.75rem, 2.125rem)` (`22px–34px`)
  - `.public-type-card`: `clamp(1.1875rem, 0.55vw + 0.95rem, 1.5rem)` (`19px–24px`)
  - `.public-type-lead`: `clamp(1.0625rem, 0.35vw + 0.95rem, 1.25rem)` (`17px–20px`)

---

## 4. Brand Artwork & Logo Strategy

1. **Owner-Supplied Raster Master:** `E:\Visual Vibe Media\VVM - Logo Main_2@4x.png` (`4394×2661`, transparent black/gold artwork for light backgrounds) is archived at `storage/app/design-assets/logo/VVM-Logo-Main_2@4x.png` and resampled cleanly without aspect-ratio distortion to `public/images/brand/vvm-logo-light.png` (`640×388`, `21,024` bytes).
2. **Dark Surface Logo:** Because a white/gold transparent raster or SVG export from `Logo VVM Main.ai` was not supplied, `BrandLogo` renders the approved Montserrat `VISUAL VIBE / MEDIA` typographic lockup on Obsidian dark surfaces (or an admin-uploaded Media Library logo when set via Settings).
3. **Favicon:** No approved favicon bundle was supplied; `resources/views/app.blade.php` binds `<link rel="icon" href="{{ $page['props']['publicSite']['brand']['favicon'] ?? 'data:,' }}">`.

---

## 5. Layout, Containers, Header, Navigation & Footer

- **Containers (`PublicContainer`):** `standard` (`80rem`), `wide` (`92rem`), `narrow` (`52rem`), `full` (`w-full`), with responsive horizontal gutters (`px-5 sm:px-8 lg:px-12 xl:px-16`).
- **Grid (`PublicGrid`):** `two-col`, `three-col`, `four-col`, `portfolio-two`, `editorial-split` (`lg:grid-cols-12`), `asymmetric`.
- **Sections (`PublicSection`):** `lg` (`py-16..xl:py-32`), `md` (`py-12..lg:py-24`), `sm` (`py-8..lg:py-16`), `none`, plus `obsidian-matte`, `graphite-atmosphere`, and `champagne-satin` textures.
- **Header (`PublicHeader`):** Supports `transparent` (Hero overlay transitioning smoothly via rAF-throttled `useHeaderScroll`), `solid` (Obsidian), and `light` (Ivory) states.
- **Phased Route Availability (`PublicSiteDataService`):**
  - Resolves all 7 canonical destinations (`Home`, `About Us`, `Services`, `Industries`, `Our Work`, `Film Promotions`, `Contact`).
  - Only emits clickable links where `Route::has(...)` is true (or `previewMode` is explicitly passed in `/dev/design-system`), preventing premature 404 navigation while keeping `Services` (9 items, preserving `N-HOUSE PR & PUBLIC RELATIONS` and canonical `/film-promotions`) and `Industries` (6 items) driven by published DB records.
- **Footer (`PublicFooter`):** 4-column editorial layout displaying only confirmed email (`info@visualvibemedia.in`), hiding unconfirmed phone/address/hours/social links and unpublished legal routes.

---

## 6. Security, Privacy, Rich Text, Motion & Error Architecture

- **Safe Links (`resources/js/lib/public/links.ts`):** `isSafePublicHref()` blocks `javascript:`, `data:`, `//`, and non-HTTPS schemes; `resolveApprovedVideoEmbedUrl()` restricts embeds to parsed `youtube-nocookie.com` / `player.vimeo.com` URLs; `PublicContentResolver` never serializes private settings, draft revisions, demo projects, unverified metrics, or private media.
- **Safe Rich Text:** `RichTextRenderer` renders `RichTextSanitizer::toAst()` JSON AST strictly via React elements without `dangerouslySetInnerHTML`.
- **Controlled Section Mapping (`CmsSectionRenderer`):** Maps allowlisted `App\Enums\SectionType` keys to typed React components; omits empty optional sections (`portfolio_showcase`, `testimonials`, `client_logos`, `faqs`) without fabricating placeholder work.
- **Motion Responsibilities (Phase 09Q Architecture):**
  - `motion/react` (`<LazyMotion features={domAnimation}>`, `<MotionConfig reducedMotion="user">` root, `ScrollReveal`, `StaggerItem`, `PageTransition`, `MobileNavDrawer`, desktop nav menus) handles UI interactions, progressive layout reveals, and Inertia navigation cues (`router.on('start' | 'finish')`) without inflating public routes with drag/layout runtimes.
  - Dynamic-imported `gsap` (`loadGsap()` + `gsap/dist/ScrollTrigger` via `useCinematicScene()`, `ImageReveal`, `ParallaxMedia`, `CinematicHeading`, `AnimatedCounter`, `ProcessSteps`, and `FilmLifecycleOverview`) executes post-mount, isolates desktop parallax (`>= 64rem`), cleans up via `gsap.matchMedia().revert()`, and skips loading entirely under `prefers-reduced-motion: reduce`. See [Motion Design System](MOTION_DESIGN_SYSTEM.md) and [Performance Optimization Report](PERFORMANCE_OPTIMIZATION_REPORT.md).
- **Standalone Error Pages (`resources/views/errors/{minimal,403,404,429,500,503}.blade.php`):** Render branded Obsidian/Gold templates directly in Blade with no database dependency and accurate HTTP status codes.
- **Dev Showcase Guard (`EnsureDevelopmentShowcaseEnabled`):** `/dev/design-system` returns `404` outside `local`/`testing` (or when `VVM_DESIGN_SHOWCASE=false`) and sets `X-Robots-Tag: noindex, nofollow` and `Cache-Control: no-store, private`.
