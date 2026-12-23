# Portfolio Filtering, Pagination & SEO Architecture

**Endpoint:** `GET /portfolio` (`public.portfolio.index`)  
**Query Parameters:** `?category={slug}&service={slug}&industry={slug}&q={keyword}&page={n}`

---

## 1. Server-Side Filtering Semantics
- **Combination Rule:** All active filters combine using strict `AND` semantics (`category AND service AND industry AND search`).
- **Duplicate Prevention:** All pivot filters use `whereHas(...)` subqueries rather than SQL joins so projects assigned to multiple categories, services, or industries appear once per page without duplication.
- **Public Search Scope:** `q` (max 100 chars trimmed, SQL LIKE wildcards escaped) searches strictly public `title` and `short_description`. Private client notes, internal `overview` copy, unapproved client names, and draft case studies are never queried.
- **Resilient Invalid Parameters:** Non-matching or malformed slugs safely return `0` matching rows (`"No projects match the selected filters."` + `Clear Filters`) instead of throwing SQL or 500 errors.

---

## 2. Non-Disclosure of Private Taxonomies
- `PublicPortfolioResolver::buildPublicFilterOptions()` queries `PortfolioCategory`, `Service`, and `Industry` intersected with `PortfolioProject::published()` via `whereHas` (`status = published`, `published_at <= now()`, `is_demo = false`, `confidentiality_level = public`).
- Categories or services associated exclusively with draft, private, confidential, or demo projects are excluded from public filter tabs, dropdowns, and counts.

---

## 3. Shareable State, Relative Pagination & Filter SEO
- Changing any filter resets `page` to `1` via Inertia `router.get('/portfolio', ...)` with browser history support and refresh-safe URLs.
- Pagination size defaults to `9` per page (CMS-configurable `per_page` bounded `6..24`).
- `PublicPortfolioResolver::toRelativePaginationUrl()` normalizes Laravel paginator URLs to relative paths (`/portfolio?page=2`), ensuring clickable SSR/Inertia navigation across both local development (`http://127.0.0.1:8000`) and HTTPS production (`https://visualvibemedia.in`) while passing `isSafePublicHref()`.
- **Filter Indexation Prevention:** Whenever any filter is active or `page > 1`, `seo.robots_index` is forced to `false` (`robots_follow = true`) and `seo.canonical` remains locked to `https://visualvibemedia.in/portfolio` to prevent duplicate filter-combination indexation.
