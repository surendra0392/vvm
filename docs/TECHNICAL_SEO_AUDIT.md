# Technical SEO Audit & Validation Engine

**Service:** `App\Services\Seo\SeoAuditService`  
**Screens:** `/admin/seo` (`index.tsx`) & `/admin/seo/issues` (`issues.tsx`)

## Deterministic Diagnostics (No Fabricated Metrics)
- **Inventory & Indexability Breakdown:** Counts total inventory items, published indexable vs non-indexable items, items using template/global fallbacks (`using_fallback_metadata`), missing explicit titles/descriptions, duplicate effective titles, missing OG images, public media assets lacking `alt_text`, active redirects, redirect chains, and sitemap URL count.
- **Internal Link Integrity Monitor (`checkInternalNavigationLinks()`):** Inspects all published `MenuItem` destinations and detects broken/missing routes, unpublished target entities (`draft`), or canonical mismatches (`Film & Entertainment Promotions` pointing to `/services/film-entertainment-promotions` instead of `/film-promotions`).
- **Severity Tiers:** Distinguishes `critical` (redirect conflicts shadowing live canonicals, missing published descriptions with no fallback, broken nav links), `warning` (duplicate effective titles, missing OG image, redirect chains), and `improvement` (public assets missing alt text).
- **Honest Completeness Indicator:** `configuration_completeness_pct` measures deterministic setup checks (default title, default description, sitemap > 0, zero redirect chains, zero critical issues) — never Google rankings, impressions, clicks, or traffic.
