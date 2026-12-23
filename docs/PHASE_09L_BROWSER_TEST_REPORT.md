# Phase 09L Browser & SSR QA Report — About, Services & Industries Public Catalog

**Verification Date:** December 15, 2026  
**Environment:** Local Laravel 13 HTTP (`http://127.0.0.1:8000`) + Live Inertia Node SSR (`bootstrap/ssr/app.js`), MySQL (`visual_vibe_media` on `127.0.0.1:3306`) with a temporary scoped QA admin (`qa-preview-09l@visualvibemedia.in`) cleanly deleted after verification (`admin_id=7`, `info@visualvibemedia.in` with `has_2fa=0` preserved).

---

## 1. Live SSR Isolation & Fallback Verification

Checked live public routes directly against the built Vite client and Node SSR bundle (`vite build && vite build --ssr`):

| Route | Expected Pre-Publication State | HTTP Status | Observed SSR Behavior |
| --- | --- | --- | --- |
| `GET /about` | Draft CMS page fallback | **200** | Renders `PublicLayout`, safe unpublished launch fallback with visible `<h1>`, zero draft sections/private media leaked. |
| `GET /services` | Draft CMS page fallback + published catalog | **200** | Renders `PublicLayout`, visible `<h1>` fallback, 9 published service entries; `Film & Entertainment Promotions` marked disabled (`available: false`). |
| `GET /services/digital-marketing` | Published service detail | **200** | Renders service detail SSR markup with visible `<h1>`, breadcrumb JSON-LD schema, canonical metadata, and `.webp` media paths. |
| `GET /industries` | Draft CMS page fallback + published sectors | **200** | Renders `PublicLayout`, visible `<h1>` fallback, 6 published industry sectors. |
| `GET /industries/real-estate` | Published industry detail | **200** | Renders industry detail SSR markup with visible `<h1>`, sector challenges/opportunities/approach, related services, and safe contextual enquiry fallback. |
| `GET /services/film-entertainment-promotions` | Excluded pre-Phase 09N | **404** | Correctly returns `404` without rendering a duplicate ordinary service page or redirect loop. |

---

## 2. Live Chromium Browser QA Matrix (`17` Catalog Pages — Desktop `1440×900` & Mobile `390×844`)

Executed across three scoped Chromium verification groups (`BROWSER_HOST_FACTS` origin verified: `http://127.0.0.1:8000`, `blocked_origins: none`, `0` console errors, `0` React hydration mismatches, `0` broken images):

### Group 1 (`About`, `Services Overview`, Services `#1–#4`, Navigation & Mobile Drawer)
*Host-verified screenshot:* `browser_evidence/346b0e68-9636-4b2c-9261-d721ba1976c8/final_step_58.png`
- **`/` Mega Menu & Dropdowns:** Desktop `Services` Mega Menu displays all 9 services (8 navigable links + disabled `Film & Entertainment Promotions`); `Industries` dropdown lists all 6 industry sectors; `390×844` Mobile Navigation Drawer opens/closes cleanly.
- **`GET /services/film-entertainment-promotions`:** Verified HTTP `404`.
- **`/admin/pages/2/preview` (`About Us` Draft Preview):** 08B hero, editorial story, vision/mission, vertical positioning, philosophy/values, and optional social proof omission verified at `1440×900` and `390×844`.
- **`/admin/pages/3/preview` (`Services Overview` Draft Preview):** 08C hero, interactive discipline filter (`All Services (9)` -> `"Creative Media"` filtering), how-we-work steps, and cross-industry links verified at both viewports.
- **`/admin/services/1/preview` (`Digital Marketing`):** Verified (`1440×900`, `390×844`).
- **`/admin/services/2/preview` (`Influencer Marketing`):** Verified (`1440×900`, `390×844`).
- **`/admin/services/3/preview` (`Video Production & Content Creation`):** Long title wrapping at `390×844`, editorial layout, and media verified (`0` overflow).
- **`/admin/services/4/preview` (`Creative Designing & Branding`):** Verified (`1440×900`, `390×844`).

### Group 2 (`Services #5–#9`, `Industries Overview`, Industry `#1`)
*Host-verified screenshots:* `browser_evidence/f7e53868-9759-490b-ba33-efdabfb55a62/final_step_62.png`, `browser_evidence/f7e53868-9759-490b-ba33-efdabfb55a62/final_step_70.png`
- **`GET /services/n-house-pr-public-relations` (Live Public Route):** Verified HTTP `200`, exact title `N-HOUSE PR & PUBLIC RELATIONS`, active `Services` header state (`aria-current="page"`, not `Home`), hero media loaded, `0` console errors.
- **`/admin/services/6/preview` (`Performance Marketing`):** Objective-led paid media copy & `/admin/media/18/file?variant=hero` verified at `1440×900` and `390×844`.
- **`/admin/services/7/preview` (`Podcast & Media Production`):** Studio hero `/admin/media/12/file?variant=hero` & 5-step podcast workflow verified at `1440×900` and `390×844`.
- **`/admin/services/8/preview` (`Public Relations & Promotions`):** Press hero `/admin/media/13/file?variant=hero` & 5 industry cards verified (`1440×900`, `390×844`).
- **`/admin/services/9/preview` (`N-HOUSE PR & PUBLIC RELATIONS`):** Exact naming preserved everywhere across hero, overview, capabilities, process, FAQ, and breadcrumbs (`1440×900`, `390×844`).
- **`/admin/pages/4/preview` (`Industries Overview` Draft Preview):** 08F overview hero (`/admin/media/34/file?variant=hero`), 6 sector cards, 3-step methodology, and 9-service Capabilities in Action grid verified (`1440×900`, `390×844`).
- **`/admin/industries/1/preview` (`Film & Entertainment`):** Sector hero (`/admin/media/44/file?variant=hero`), 4 challenges, 3 opportunities, 3 tailored solutions, 7 relevant services, and explicit differentiation from `/film-promotions` verified (`1440×900`, `390×844`).

### Group 3 (Industries `#2–#6`)
*Host-verified screenshot:* `browser_evidence/f98b986e-df95-40f1-92c5-a46941e7a223/final_step_53.png`
- **`GET /industries/film-entertainment` (Live Public Route):** Verified HTTP `200`, active `Industries` header state (`aria-current="page"`).
- **`/admin/industries/2/preview` (`Real Estate`):** Verified (`1440×900`, `390×844`), including interactive FAQ accordion expansion.
- **`/admin/industries/3/preview` (`Fashion & Lifestyle`):** Verified (`1440×900`, `390×844`).
- **`/admin/industries/4/preview` (`Food & Hospitality`):** Verified (`1440×900`, `390×844`).
- **`/admin/industries/5/preview` (`Corporate & Business`):** Verified (`1440×900`, `390×844`).
- **`/admin/industries/6/preview` (`Consumer Brands`):** Verified (`1440×900`, `390×844`).

---

## 3. Defects Caught & Fixed During Browser Visual QA

1. **Missing `<h1>` on Draft Fallbacks (`about`, `services`, `industries`):**
   - *Finding:* Unpublished fallback views rendered `<h2>` without a page `<h1>`.
   - *Fix:* Added `headingTag="h1"` to fallback `<SectionHeading>` components in `AboutComposition.tsx`, `ServicesIndexComposition.tsx`, and `IndustriesIndexComposition.tsx`.
2. **Duplicate Heading Copy in Catalog Seed Data:**
   - *Finding:* Duplicate `"Creative Growth Partners."` phrase on `about` intro and `"Consumer Brands Brands"` typo in `consumer-brands` `industry-process` heading.
   - *Fix:* Corrected in `database/seeders/Support/PublicCatalogData.php` and local MySQL `page_sections`.
3. **Mobile Long-CTA Clipping at `390×844` (`public-button.tsx`):**
   - *Finding:* Group 2 mobile audit detected long dynamic CTA buttons (`"Discuss Your Public Relations & Promotions Requirements"`, `"Discuss Your N-HOUSE PR & PUBLIC RELATIONS Requirements"`, `"Discuss a Film & Entertainment Campaign"`) exceeding `390px` inside `overflow-hidden` frames because `PublicButton` forced `whitespace-nowrap`.
   - *Fix:* Updated `resources/js/components/public/buttons/public-button.tsx` to `max-w-full text-center leading-snug whitespace-normal sm:whitespace-nowrap` and rebuilt (`npm run build:ssr`).
   - *Re-Verification (`390×844` in Group 2, `final_step_70.png`):* All CTA buttons on `/admin/services/8/preview`, `/admin/industries/1/preview`, and `/admin/services/9/preview` wrapped cleanly inside `x: 37, width: 301, right: 338 <= 390` with `0` clipping, `0` console errors, and `0` broken media.

---

## 4. Post-QA Cleanup Verification

Confirmed directly against `visual_vibe_media` after Group 2 completed:
- Deleted temporary QA admin (`qa-preview-09l@visualvibemedia.in`), sessions, and role pivot rows (`DELETED QA admin id=8`).
- Verified only `id=7 email=info@visualvibemedia.in has_2fa=0` remains in `admins`.
