# SEO & Search Discovery Audit Report (Phase 10A)

Verified across SSR HTML output, dynamic `/sitemap.xml`, `/robots.txt`, redirect behavior, metadata resolution, structured data, and draft/admin exclusion.

## 1. Technical SEO Verification Results

| Check Area | Observed Verification Result | Status |
| --- | --- | --- |
| **SSR Titles, Descriptions & Canonical Tags** | All `23` published public routes returned `200 OK` with SSR-rendered `<h1>`, `<title>`, `<meta name="description">`, and `<link rel="canonical">` (`allSsrH1: true`, `allCanonical: true` on QA clone) (`VERIFIED PASS`). | **VERIFIED PASS** |
| **Open Graph, Social Cards & JSON-LD** | `PageHead` emits structured Open Graph/Twitter meta plus sanitized `application/ld+json` schemas (`hasJsonLd: true` across all `23` pages, zero XSS injection risk via `<` escaping) (`VERIFIED PASS`). | **VERIFIED PASS** |
| **Canonical Film Promotions Routing** | `/services/film-entertainment-promotions` cleanly executes `301 -> /film-promotions`; `/enquiries` executes `301 -> /contact`; zero competing duplicate URLs in `/sitemap.xml` (`VERIFIED PASS`). | **VERIFIED PASS** |
| **XML Sitemap (`/sitemap.xml`)** | Returned `200 OK` (`application/xml`) with exact published URL count (`23` URLs in full QA simulation; `1`–`16` in clean baseline) and real-time eviction via `HasPublication` when confidentiality or status is withdrawn (`VERIFIED PASS`). | **VERIFIED PASS** |
| **Environment-Aware `/robots.txt` & Indexing Lock** | Emits `Disallow: /` and `X-Robots-Tag: noindex, nofollow` in all non-production / locked states (`visual_vibe_media` baseline verified `allow_indexing = false`); production unlocked state emits `Disallow: /admin/`, `Disallow: /enquiries`, **`Disallow: /contact/thank-you`** (`FIXED AND VERIFIED`), and `Disallow: /dev/` alongside `Sitemap:` directive (`FIXED AND VERIFIED`). | **FIXED AND VERIFIED** |
| **Draft, Admin & 404 Exclusion** | Unpublished pages (`privacy-policy`, `terms-and-conditions`) return `404` on clean baseline; `/admin/*` always returns `X-Robots-Tag: noindex, nofollow` + `private, no-store`; unknown URLs return branded `404` with `noindex, nofollow` (`VERIFIED PASS`). | **VERIFIED PASS** |

## 2. Authenticity & Pre-Launch SEO Requirements (`PENDING CLIENT INPUT` / `PENDING DEPLOYMENT CONFIGURATION`)

- Structured data Organization `sameAs`, `telephone`, and `address` fields intentionally omit unconfirmed placeholders until verified in `/admin/settings/company`.
- Search Console (`google_site_verification`) and Bing (`msvalidate.01`) tokens and default `1200x630` Open Graph social artwork must be populated before Super Admin unlocks `seo.allow_indexing = true`.
