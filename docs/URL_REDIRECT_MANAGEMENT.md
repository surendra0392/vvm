# URL Redirect Management

**Model:** `App\Models\Redirect` (migration `2026_12_11_000007` + `2026_12_16_000002`: `destination` `varchar(2048)`, `description`, `updated_by_admin_id`)  
**Service:** `App\Services\Seo\RedirectService`  
**Middleware:** `App\Http\Middleware\HandleConfiguredRedirects` (prepended globally in `bootstrap/app.php`)  
**Admin UI:** `GET /admin/seo/redirects` (`RedirectController`, `resources/js/pages/admin/seo/redirects.tsx`)

## Validation & Loop Safety
- **Reserved Source Paths Rejected:** `/admin`, `/enquiries`, `/robots.txt`, `/sitemap.xml`, `/up`, `/dev`, `/storage`, `/api`, `/sanctum`.
- **Self-Loops & Direct/Multi-Hop Circular Loops Rejected:** `RedirectService::validatePayload()` traverses active redirect targets up to 10 hops and throws validation errors if `source_path` cycles back to itself.
- **Canonical Protection & Status Codes:** Supports HTTP `301` / `302`; external `https://` destinations require `seo.indexing.manage` and explicit `allow_external` confirmation (`SafeDestination::external`).
- **Execution:** `HandleConfiguredRedirects` intercepts safe `GET`/`HEAD` requests outside `/admin` using the cached redirect map (`seo.redirects.active`), records `hit_count` + `last_hit_at`, preserves query strings safely, and busts sitemap cache on changes.
