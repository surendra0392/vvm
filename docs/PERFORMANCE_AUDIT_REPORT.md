# Performance & Animation Audit Report (Phase 10A)

Verified against production Vite client (`npm run build`) and Node SSR (`npm run build:ssr` + `php artisan inertia:start-ssr`) builds served locally over PHP `8.4.28` + MySQL `8.4.13`.

> **Measurement Boundary:** Laboratory timings below were captured on local loopback (`127.0.0.1:8012`, desktop `1440x900`) and **must not** be presented as collected production Real-User / Field Core Web Vitals (CrUX INP/LCP) until live domain telemetry is available.

## 1. Bundle, Query & Asset Priority Architecture

| Optimization Metric | Measured Verification |
| --- | --- |
| **Client Entry & Split Chunks (`npm run build:ssr`)** | Route-split CSS (`app.css`: `118.64 KB` / `18.29 KB` gzip), SSR bundle (`bootstrap/ssr/app.js`: `88.15 KB` / `20.96 KB` gzip); isolated vendor chunks (`vendor-react`, `vendor-gsap`, `vendor-icons`); admin shells split cleanly behind dynamic `import()` so public routes fetch `0 KB` of admin UI (`VERIFIED PASS`). |
| **Above-the-Fold Media Priority** | Homepage Hero Slide 1 sets `fetchpriority="high"` + `decoding="sync"`, while Slides 2–3 and lower sections (`loading="lazy"`) defer until scrolled or activated; verified cleanly in Chrome with 27 offscreen `loading="lazy"` images deferred cleanly and `0` broken eager images (`VERIFIED PASS`). |
| **Webfont Loading** | `0` external blocking webfont CDN requests; design system uses self-hosted local/fallback stack cleanly (`PENDING CLIENT INPUT` for licensed `.woff2` files). |
| **Database Query Efficiency** | Batched `PublicContentResolver` / `PublicSiteDataService` media loading active (`31` queries on `/` public resolution from Phase 09Q); `applySecurityHeaders` runs `0` DB queries (`VERIFIED PASS`). |
| **Animation Lifecycle & Reduced Motion** | Root wrapped in `<LazyMotion features={domAnimation}>` + `<MotionConfig reducedMotion="user">`; GSAP + `ScrollTrigger` load asynchronously post-mount inside `useCinematicScene` and dispose via `ctx.revert()`; verified under `prefers-reduced-motion: reduce` on `/about` with `h1` computed `opacity: "1"` (`VERIFIED PASS`). |

## 2. Browser Timing Measurements (`127.0.0.1:8012`, Loopback, Warm SSR Worker)

| Browser | Navigation TTFB | DOM Interactive | Page Load | First Contentful Paint (FCP) | JS / CSS Transfer (1440x900) | Phase 09Q LCP Reference (`1440x900` / Mobile) |
| --- | --- | --- | --- | --- | --- | --- |
| **Google Chrome `158.0.8127.109`** | `638 ms` | `677 ms` | `762 ms` | `868 ms` | `658 KB` JS (`24` total requests) / `208 KB` CSS | Phase 09Q measured `/` LCP `1684 ms` (desktop), `1256 ms` (mobile), `CLS = 0` |
| **Microsoft Edge `159.0.4402.55`** | Measured (`608 ms` baseline pass) | Measured (`652 ms` pass) | Measured (`758 ms` pass) | Measured (`784 ms` pass) | `0` failed requests, `0` console/hydration errors | Phase 09Q Edge `/` LCP `1012 ms`, `CLS = 0` |

## 3. Target Thresholds & Real-User Pending Items

- Local lab runs satisfy **LCP <= 2.5s**, **CLS <= 0.1** (`0`), zero blocking animations, and deferred offscreen imagery (`VERIFIED PASS`).
- **Production Verification Required (`PENDING DEPLOYMENT CONFIGURATION`):** Capture Lighthouse scores (Performance `90+`, Accessibility `95+`, Best Practices `95+`, SEO `95+`) and real-user Web Vitals / CDN caching behavior against the live `https://visualvibemedia.in/` edge environment once final brand assets and R2/CDN caching headers are provisioned.
