# XML Sitemap Architecture

**Service:** `App\Services\Seo\SitemapGeneratorService`  
**Controller:** `App\Http\Controllers\Public\SitemapController` (`GET /sitemap.xml`)  
**Cache Keys:** `seo.sitemap.xml` / `seo.sitemap.meta` (`PublicCacheInvalidator`, 6h TTL, busted automatically on publication/unpublication/redirect mutations or via `POST /admin/seo/sitemap/regenerate`).

## Strict Inclusion & Exclusion Rules
- **Included (canonical `https://visualvibemedia.in` URLs only):**
  - Published CMS pages (`home`, `about`, `services`, `industries`, `portfolio`, `film-promotions`, `contact`, legal pages, custom pages `/pages/{slug}`) whose published SEO snapshot permits sitemap & indexing.
  - Published ordinary Services (`/services/{slug}`) except `ServiceDestination::DedicatedPage` (`film-entertainment-promotions` is excluded because `/film-promotions` is canonical).
  - Published Industries (`/industries/{slug}`).
  - Published Portfolio Projects (`/portfolio/{slug}`) where `is_demo = false` AND `confidentiality_level = public`.
- **Excluded Strictly:** Draft/archived content, `noindex` / `include_in_sitemap = false` records, active redirect source paths, demo/confidential projects, `/services/film-entertainment-promotions`, `/contact/thank-you`, `/admin/*`, and `/dev/design-system`.
- **HTTP Headers:** `Content-Type: application/xml; charset=UTF-8`, `X-Robots-Tag: noindex, nofollow`.
