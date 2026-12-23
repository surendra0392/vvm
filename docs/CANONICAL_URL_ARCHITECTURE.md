# Canonical URL Architecture

**Resolver:** `App\Services\Seo\CanonicalUrlResolver`  
**Base Domain:** `rtrim(config('site.canonical_url'), '/')` (`https://visualvibemedia.in`)

## Canonical Rules by Route Type
- **Core Pages:** `/` (`home`), `/about`, `/services`, `/industries`, `/portfolio`, `/film-promotions`, `/contact`, `/privacy-policy`, `/terms-and-conditions`, `/pages/{slug}` (`custom`).
- **Services:** `/services/{slug}`, with the dedicated Film Promotions exception (`ServiceDestination::DedicatedPage` -> always `/film-promotions`, while `/services/film-entertainment-promotions` returns `301 -> /film-promotions`).
- **Industries & Portfolio Projects:** `/industries/{slug}` and `/portfolio/{slug}`.
- **Pagination & Filter Normalization (`PublicPortfolioResolver`):**
  - Clean paginated requests (`/portfolio?page=N`, `N > 1`, no filter parameters) emit a self-canonical `https://visualvibemedia.in/portfolio?page=N`.
  - Filtered requests (`category`, `service`, `industry`, `q`) emit the clean base canonical `https://visualvibemedia.in/portfolio` together with `robots_index = false` to avoid duplicate filter combination indexation.
- **Admin Canonical Overrides (`CanonicalUrlResolver::validateOverride()`):**
  - Strips query strings/fragments when normalizing internal overrides and rejects self-referencing redirect paths, `/admin` destinations, `/contact/thank-you`, and `/dev/`.
  - Cross-domain external canonical overrides require `seo.indexing.manage` (Super Admin) plus explicit `allow_cross_domain_canonical` confirmation.
