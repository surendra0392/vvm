# Visual Vibe Media — SEO Management Architecture

Phase 09P implements an integrated database-backed SEO management module inside the existing custom React administration panel alongside the Phase 09E.1 published-revision content model.

## Module Structure & Admin Routes
All routes live under `routes/admin.php` inside the authenticated administrator session middleware group, carry `X-Robots-Tag: noindex, nofollow`, and are excluded from SSR (`$withoutSsr`):

| Area | Route | Controller | Permission |
| --- | --- | --- | --- |
| SEO Overview | `GET /admin/seo` (`admin.seo.index`) | `SeoDashboardController` | `seo.view` |
| Content Inventory | `GET /admin/seo/inventory` (`admin.seo.inventory`) | `SeoInventoryController` | `seo.view` |
| Metadata Editor | `GET/PATCH /admin/seo/metadata/{type}/{id}` (`admin.seo.metadata.edit`, `.update`) | `SeoMetadataController` | `seo.view` / `seo.update` |
| Global SEO Defaults | `GET/PATCH /admin/seo/defaults` (`admin.seo.defaults`, `.update`) | `SeoSettingsController` | `seo.view` / `seo.update` |
| Structured Data | `GET/PATCH /admin/seo/structured-data` (`admin.seo.structured-data`, `.update`) | `SeoSettingsController` | `seo.view` / `seo.update` |
| Sitemap & Robots | `GET /admin/seo/sitemap-robots` (`admin.seo.sitemap-robots`) | `SeoSettingsController` | `seo.view` |
| Regenerate Sitemap | `POST /admin/seo/sitemap/regenerate` (`admin.seo.sitemap.regenerate`) | `SeoSettingsController` | `seo.sitemap.manage` |
| Indexing Release Gate & Robots | `PATCH /admin/seo/robots` (`admin.seo.robots.update`) | `SeoSettingsController` | `seo.indexing.manage` + recent password + rate limit |
| Redirects CRUD | `GET/POST/PATCH/DELETE /admin/seo/redirects` (`admin.seo.redirects.*`) | `RedirectController` | `seo.view` / `seo.update` |
| SEO Issues & Links | `GET /admin/seo/issues` (`admin.seo.issues`) | `SeoDashboardController` | `seo.view` |

## Publication Snapshot Isolation
Editing a record's `SeoMetadata` updates the working draft in `seo_metadata`. `ContentGraphService::captureSnapshot()` freezes `seo` fields (including `robots_mode`, `twitter_card_type`, and `structured_data`) into immutable `content_revisions` when published. Public responses resolve SEO solely from the published snapshot (or canonical fallback rules), ensuring unreleased SEO edits never leak publicly.

See also:
- [SEO Metadata Resolver](SEO_METADATA_RESOLVER.md)
- [SEO Content Inventory](SEO_CONTENT_INVENTORY.md)
- [Global Settings Architecture](GLOBAL_SETTINGS_ARCHITECTURE.md)
