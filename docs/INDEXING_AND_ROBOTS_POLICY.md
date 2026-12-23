# Search Indexing & Robots Policy

Visual Vibe Media uses defense-in-depth across environment detection, an explicit Super Admin release gate, per-record robots controls, HTTP headers, and `/robots.txt`.

## 1. Environment & Global Release Gate
- `seo.allow_indexing` (boolean, default `false`) requires `seo.indexing.manage` (`super-admin` only), recent password confirmation (`admin.confirmed`), and security rate limiting (`throttle:admin-security`).
- When `! app()->isProduction()` **or** `! seo.allow_indexing`:
  - `PreventAdminIndexing` emits `X-Robots-Tag: noindex, nofollow` across public responses.
  - `GET /robots.txt` (`RobotsTxtController`, replacing static `public/robots.txt`) serves:
    ```text
    # Visual Vibe Media — Non-production or indexing release gate locked
    User-agent: *
    Disallow: /
    ```
  - Every `PageHead` renders `<meta name="robots" content="noindex, nofollow">`.

## 2. Production Unlocked Mode (`app()->isProduction() && seo.allow_indexing`)
- `/robots.txt` serves `Allow: /`, disallows `/admin/`, `/enquiries`, `/dev/`, appends any validated custom rules (`Allow:` / `Disallow:` prefix-checked), and declares `Sitemap: https://visualvibemedia.in/sitemap.xml`.
- Reserved routes (`/admin*`, `/contact/thank-you`, `/sitemap.xml`, `/dev/design-system`, admin previews, filtered `/portfolio` queries) always enforce `noindex, nofollow`.

## 3. Record-Level `robots_mode`
Added in migration `2026_12_16_000002` with CHECK constraint `robots_mode IN ('inherit', 'index', 'noindex')`:
- `inherit`: follows `robots_index` & `include_in_sitemap` alongside the global release gate.
- `index`: explicitly permits indexing when published and unlocked.
- `noindex`: forces `noindex` regardless of global release state and excludes the record from `/sitemap.xml`.
- Legacy Phase 09K/09L seeders (`HomepageSeeder`, `PublicCatalogSeeder`) were aligned to `robots_index = true, robots_follow = true` alongside an idempotent normalization helper in `Phase09pSettingsAndLegalSeeder` so unlocking production indexing automatically indexes published core/catalog routes.
