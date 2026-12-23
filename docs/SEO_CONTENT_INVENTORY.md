# SEO Content Inventory

**Service:** `App\Services\Seo\SeoAuditService::buildInventory()`  
**Controller:** `App\Http\Controllers\Admin\Seo\SeoInventoryController`  
**UI:** `resources/js/pages/admin/seo/inventory.tsx`

## Inventory Sources & Canonical Exclusions
- **Pages:** All `Page` records (`home`, `about`, `services`, `industries`, `portfolio`, `film-promotions`, `contact`, legal pages, and custom pages), mapping `page_type = legal` cleanly as `legal` content type.
- **Services:** All ordinary detail services (`destination_type != dedicated_page`). `Film & Entertainment Promotions` is intentionally skipped from duplicate service rows because `/film-promotions` owns its single canonical destination.
- **Industries:** All 6 `Industry` catalog records.
- **Portfolio Projects:** All non-demo, `confidentiality_level = public` projects (private/NDA and demo fixtures never enter public SEO surfaces).

## Filtering & Read-Only Metrics
- Supports server-backed filtering by `search`, `type` (`page`, `service`, `industry`, `portfolio`, `legal`), `status` (`published`, `draft`, `archived`), and `issue` (`missing_title`, `missing_description`, `missing_image`, `duplicate_title`).
- Distinguishes **working-draft metadata** (`seo_metadata`) from **published effective metadata** (`SeoMetadataResolver`) and links directly to `/admin/seo/metadata/{type}/{id}` and the entity's CMS editor.
