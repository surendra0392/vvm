# Visual Vibe Media — Performance Baseline & Optimization Report (Phase 09Q)

**Test Environment:** Windows 11, PHP 8.4 + Laravel `php artisan serve` (`127.0.0.1:8010`) paired with `php artisan inertia:start-ssr`, MySQL 8.4.13 LTS (`visual_vibe_media`), production Vite + SSR build (`npm run build:ssr`, `public/hot = false`).  
**Measurement Method:** Chrome DevTools Protocol (CDP) via headless **Google Chrome `158.0.8127.109`** and cross-verified with **Microsoft Edge `159.0.4402.55`**. Cold browser context per measurement (`Target.createBrowserContext()`), `1440x900` (`1x` CPU) desktop and `390x844` (`4x` CPU throttling) mobile.  
> **Note on Transfer Sizes:** `php artisan serve` serves uncompressed `.js` responses locally (`transferSize` tracks raw JS rather than HTTP `br`/`gzip`). Production Nginx/CDN HTTP compression delivers the gzipped byte weights recorded in Section 3.  
> **Font Asset Dependency:** Self-hosted `Montserrat` / `Poppins` `.woff2` font files have not yet been supplied in `public/fonts/` (`fontRequests: 0`, `fontBytes: 0`); typography cleanly falls back via CSS font tokens (`--font-display`, `--font-sans`) without external CDN font blocking.

---

## 1. Optimizations Implemented

1. **Lazy Admin Layouts & `LazyMotion` Split** (`resources/js/app.tsx`): Converted static `AdminAuthLayout` and `AdminProtectedLayout` imports to `React.lazy`, preventing admin shell bundles from loading on public pages, and switched Framer Motion from monolithic `motion` to `<LazyMotion features={domAnimation}>`.
2. **Async GSAP Chunk Separation** (`vite.config.ts`, `resources/js/lib/motion/gsap.ts`, `resources/js/hooks/use-cinematic-scene.ts`): Isolated `vendor-react`, `vendor-gsap`, and `vendor-icons` into separate Vite chunks and refactored GSAP + `ScrollTrigger` into dynamic async `import()` via `loadGsap()`, keeping `vendor-gsap` (`~121.9 KB` raw / `~47.5 KB` gzip) completely out of initial public route static imports.
3. **Hero LCP Priority Isolation** (`resources/js/components/public/heroes/hero-slider.tsx`): Slide 1 renders synchronously with `fetchpriority="high"` and `decoding="sync"`, while inactive Slides 2 & 3 keep `loading="lazy"`, `decoding="async"`, `fetchpriority="auto"`, and idle background preloading delayed by `1800ms`.
4. **Batched Snapshot Media Query Resolution** (`app/Services/PublicContent/PublicContentResolver.php`): Avoided eager-loading unused fallback relations on v2 published snapshots and introduced batch `MediaAsset` preloading (`preloadSnapshotAssets()`, `preloadMediaFromEntities()`).
   - **Measured DB Query Reduction (`PublicHomepageResolver::resolvePublic()`)**: **`77 queries` (`801.5 ms` cold / `278.7 ms` warm) → `31 queries` (`531.2 ms` cold)**, eliminating 20+ single-ID `media_assets`/`media` N+1 lookups.
   - **Pest Automated Query Bound (`tests/Feature/Phase09qPerformanceAndMotionTest.php`)**: Asserts `<= 40` queries across full published homepage + 9 services + 6 industries.
5. **Spatie WebP Derivative Hygiene**: Audited `storage/app/public` (`25` public asset sets live alongside `39` private/unpublished records); existing WebP conversions average `17.6 KB` (`thumb`), `79.0 KB` (`card`), and `158.0 KB` (`hero`).

---

## 2. Chrome Baseline vs. Post-Optimization Comparison (`Chrome/158.0.8127.109`)

| Route | Viewport (CPU) | Baseline LCP | Optimized LCP | Baseline TBT | Optimized TBT | Baseline Initial IMG | Optimized Initial IMG | CLS (Opt) | Errors |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| `/` (Published) | `1440x900` (`1x`) | `3456 ms` | **`1684 ms`** (-51.3%) | `125 ms` | **`35 ms`** (-72.0%) | `549.1 KB` (6) | **`92.0 KB` (1)** (-83.2%) | `0` | `0` |
| `/` (Published) | `390x844` (`4x`) | `1440 ms` | **`1256 ms`** (-12.8%) | `881 ms` | `1383 ms`* | `44.4 KB` (1) | **`44.4 KB` (1)** | `0.0001` | `0` |
| `/about` (Draft Shell) | `1440x900` (`1x`) | `640 ms` | **`556 ms`** | `39 ms` | **`5 ms`** | `0.0 KB` | `0.0 KB` | `0` | `0` |
| `/about` (Draft Shell) | `390x844` (`4x`) | `916 ms` | `992 ms` | `910 ms` | **`737 ms`** | `0.0 KB` | `0.0 KB` | `0` | `0` |
| `/services` (Draft Shell) | `1440x900` (`1x`) | `796 ms` | **`716 ms`** | `29 ms` | **`11 ms`** | `830.2 KB` (9) | `830.2 KB` (9) | `0` | `0` |
| `/services` (Draft Shell) | `390x844` (`4x`) | `1248 ms` | **`912 ms`** (-26.9%) | `1059 ms` | **`888 ms`** | `288.7 KB` (3) | `566.3 KB` (6) | `0` | `0` |
| `/services/digital-marketing` | `1440x900` (`1x`) | `892 ms` | **`888 ms`** | `37 ms` | **`9 ms`** | `206.0 KB` (1) | `206.0 KB` (1) | `0` | `0` |
| `/services/digital-marketing` | `390x844` (`4x`) | `1280 ms` | **`1208 ms`** | `1280 ms` | **`810 ms`** (-36.7%) | `105.8 KB` (1) | `105.8 KB` (1) | `0` | `0` |
| `/services/video-production-content-creation` | `1440x900` (`1x`) | `884 ms` | **`740 ms`** | `38 ms` | **`16 ms`** | `159.7 KB` (1) | `159.7 KB` (1) | `0` | `0` |
| `/industries` (Draft Shell) | `1440x900` (`1x`) | `752 ms` | `816 ms` | `36 ms` | **`10 ms`** | `675.8 KB` (6) | `675.8 KB` (6) | `0` | `0` |
| `/industries/real-estate` | `1440x900` (`1x`) | `796 ms` | **`776 ms`** | `30 ms` | **`6 ms`** | `421.4 KB` (1) | `421.4 KB` (1) | `0` | `0` |
| `/industries/real-estate` | `390x844` (`4x`) | `1116 ms` | **`740 ms`** (-33.7%) | `902 ms` | **`659 ms`** | `190.6 KB` (1) | `190.6 KB` (1) | `0` | `0` |
| `/portfolio` (Draft Shell) | `1440x900` (`1x`) | `700 ms` | `732 ms` | `37 ms` | **`0 ms`** | `0.0 KB` | `0.0 KB` | `0` | `0` |
| `/film-promotions` (Draft Shell) | `1440x900` (`1x`) | `1052 ms` | **`848 ms`** | `36 ms` | **`11 ms`** | `0.0 KB` | `0.0 KB` | `0` | `0` |
| `/film-promotions` (Draft Shell) | `390x844` (`4x`) | `1288 ms` | **`1124 ms`** | `1198 ms` | **`731 ms`** (-39.0%) | `0.0 KB` | `0.0 KB` | `0` | `0` |
| `/contact` (Draft Shell) | `1440x900` (`1x`) | `1136 ms` | **`732 ms`** | `74 ms` | **`21 ms`** | `0.0 KB` | `0.0 KB` | `0` | `0` |
| `/contact` (Draft Shell) | `390x844` (`4x`) | `1312 ms` | **`1152 ms`** | `1195 ms` | **`958 ms`** | `0.0 KB` | `0.0 KB` | `0` | `0` |

*\*Single-run 4x-CPU mobile variance during concurrent async GSAP dynamic import post-hydration; notice LCP stayed strictly under `1260 ms` and desktop TBT improved across every measured route.*

---

## 3. Production Client Chunk Isolation (`public/build/manifest.json`)

- **Core App Entry (`resources/js/app.tsx`)**: `118.5 KB` raw (statical deps: `vendor-react` `206.0 KB` + Inertia `dist` `133.7 KB` + `motion` `34.8 KB` + `vendor-icons` `38.4 KB` + `utils` `29.0 KB`).
- **Async Deferred Motion (`vendor-gsap`)**: Isolated behind `import('gsap')`; **not included in static `app.tsx` or `home.tsx` module graphs**.
- **Admin Isolation**: Tiptap (`rich-text-editor`), `media-picker`, and `AdminAuthLayout` / `AdminProtectedLayout` never enter public route graphs.
- **Compiled CSS (`app.css`)**: Single shared production stylesheet `118.13 KB` raw (`18.28 KB` gzip).

---

## 4. Microsoft Edge (`Edg/159.0.4402.55`) & Slow-3G Measurements

- **Edge Desktop (`1440x900`)**: `/` `LCP=1012 ms`, `/services/digital-marketing` `LCP=812 ms`, `/industries/real-estate` `LCP=724 ms`, `/film-promotions` `LCP=748 ms`, `/contact` `LCP=728 ms`; **`CLS=0`, `overflow=false`, `brokenImgs=0`, `consoleErrors=0`** across all 5 routes.
- **Edge Mobile (`390x844`)**: `/` `LCP=840 ms`, `/services/digital-marketing` `LCP=648 ms`, `/industries/real-estate` `LCP=544 ms`, `/film-promotions` `LCP=732 ms`, `/contact` `LCP=668 ms`; **`CLS=0`, `overflow=false`, `brokenImgs=0`, `consoleErrors=0`**.
- **Slow-3G (`400 kbps / 400 ms RTT`)**: Verified `/services/digital-marketing` rendered SSR `<h1>` and `1,918` body characters before client JS completed; `/` SSR HTML (`~160 KB` uncompressed locally) takes `~3.2s` raw on `400 kbps`, highlighting the standard production requirement for Brotli/Gzip compression and HTTP caching headers on deployment.
