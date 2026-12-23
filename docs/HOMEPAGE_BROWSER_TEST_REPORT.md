# Homepage SSR & Live Browser QA Report (Phase 09K)

**Verification Date:** December 15, 2026  
**Environment:** Local Laravel 13 HTTP (`http://127.0.0.1:8000`) + Live Inertia Node SSR (`127.0.0.1:13714`), MySQL 8.0 (`visual_vibe_media` on `:3306`) with temporary reversible QA publication pass (`scratch/phase09k_qa.php`), completely reverted afterward.

---

## 1. SSR Isolation & Output Verification
1. **Unpublished Draft Check (`GET /` pre-publish):**
   - `HTTP 200`, `16,382` bytes rendered SSR HTML.
   - Contains `noindex, nofollow` and safe launch fallback (`We Create. We Connect. We Make Brands Visible.`).
   - Verified zero draft leakage (`Three Disciplines.`, `Strategic Publicity`, `Why Brands Choose`, private URLs absent).
2. **Published QA State Check (`GET /` during temporary QA pass):**
   - `HTTP 200`, `155,716` bytes full SSR HTML.
   - Contains document `<h1>` (`We Create. We Connect.`), all seeded sections, `N-HOUSE PR & PUBLIC RELATIONS`, `Organization` + `WebSite` JSON-LD scripts, and `.webp` conversion URLs.
3. **Post-Cleanup Check (`GET /` after `phase09k_qa.php down`):**
   - Verified `REVERTED_DRAFT_FALLBACK=True`, `Admins=0`, `HomeStatus=draft`, `PublicAssets=0`, and `php artisan media:verify-storage` reporting `64/64` verified originals, `64` WebP conversions, and `0` private-to-public leaks.

---

## 2. Live Browser Verification Summary (Public `/` & Admin Preview `/admin/pages/1/preview`)

| Check | Outcome | Observed Evidence |
| --- | --- | --- |
| Console / Page Errors & React Hydration `#418` | **PASS** | `0` console errors, `0` page errors, `0` `#418` hydration warnings on both `/` and `/admin/pages/1/preview`. |
| Network Image Requests & WebP Delivery | **PASS** | `19/19` HTTP 200 image requests on `/`, `44/44` HTTP 200 image requests on `/admin/pages/1/preview`; `100%` served `.webp` conversions (`0` raw PNG transfers). |
| Document Heading Hierarchy (`<h1>`) | **PASS** | Exactly `1` visible `<h1>` (`We Create. We Connect.`) on public `/`; slides 2–3 use `<h2>`. |
| Hero Slider Controls & Reduced Motion | **PASS** | Slide 1–3 transitions, Pause/Play toggle (`aria-pressed`), keyboard `ArrowLeft`/`ArrowRight`, and automatic `prefers-reduced-motion` pause confirmed. |
| Header Scroll Transition & Optional Section Omission | **PASS** | Transparent top gradient transitions to solid `bg-obsidian/96` on scroll; empty Selected Work & Social Proof sections omit cleanly with zero blank gaps. |
| Responsive Horizontal Overflow (`6` Viewports) | **PASS** | Zero horizontal overflow (`scrollWidth <= clientWidth`, `main.x = 0` after horizontal wheel) at `1920×1080`, `1440×900`, `1024×768`, `768×1024`, `390×844`, and `320×568`. |
| Mobile Navigation Drawer (`390×844`) | **PASS** | Drawer opens cleanly, locks `document.body.style.overflow = "hidden"`, and `Escape` closes & unlocks body scroll. |
| Admin Preview (`/admin/pages/1/preview`) | **PASS** | Authenticated login cleanly accesses full homepage preview inside `AdminShell` with Preview Mode banner, all 7 nav items + CTA fitting on one line (`cta.right = 1360 <= 1392`), and Services Mega Menu cleanly bounded (`433.1px..1329.1px` inside `289px..1392px`). |

---

## 3. Visual Review Polishing Fixes Applied & Re-Verified
During live browser inspection of initial screenshots (`final_step_18.png` and Step 10 mobile audit), two visual polish defects were caught, corrected, rebuilt (`npm run build:ssr`), and re-verified in the live browser:
1. **`EyebrowLabel` (`typography.tsx`):** Added `shrink-0 whitespace-nowrap` to prevent the `01 /` numeral from wrapping onto two lines on `390×844` mobile screens (re-verified single-line `28.41×16.5px` in Step 33).
2. **Contained Admin Preview Header & Mega Menu (`public-header.tsx`, `services-mega-menu.tsx`):** Tightened compact spacing inside `contained` preview headers and constrained `ServicesMegaMenu` width/offset (`w-[min(88vw,56rem)]`, `-left-56`) so all 7 nav links, `"Start a Project"` CTA, and both columns of the Services Mega Menu fit with zero clipping inside the `1103px` admin preview pane (re-verified in `final_step_57.png`).
3. **Hero Slider Desktop Framing (`hero-slider.tsx`):** Widened content column (`lg:max-w-[46rem]`) for balanced headline flow over the dark left frame (re-verified in `final_step_49.png`).
