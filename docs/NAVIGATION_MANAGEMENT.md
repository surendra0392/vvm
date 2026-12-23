# Navigation Management Architecture

**Models:** `App\Models\Menu`, `App\Models\MenuItem` (migration `2026_12_16_000002`: `draft_items`, `has_unpublished_changes`, `published_at`, `published_by_admin_id`)  
**Service:** `App\Services\Settings\NavigationService`  
**Controller:** `App\Http\Controllers\Admin\Settings\NavigationController`  
**Routes:** `GET /admin/settings/navigation`, `PATCH /admin/settings/navigation/{menu}/draft`, `POST /admin/settings/navigation/{menu}/publish`, `POST /admin/settings/navigation/{menu}/discard`  
**Permissions:** `navigation.view`, `navigation.update`

## Key Capabilities & Safeguards
- **Multi-Location Support (`MenuLocation`):** Manages `primary_header`, `footer_services`, `footer_company` (`Explore`), and `footer_legal`.
- **Draft Isolation & Atomic Publication:** Edits save cleanly to `menus.draft_items` (`has_unpublished_changes = true`) without affecting live public navigation until `Publish Live Menu` atomically replaces live `menu_items` rows in a database transaction and clears `seo.sitemap` + `public.navigation` caches.
- **Canonical Target Resolution & Unpublished Protection:** Resolves typed `linkable_type` relationships dynamically (`Page`, `Service`, `Industry`, `PortfolioProject`) so slug updates reflect immediately, maps dedicated Film Promotions automatically to `/film-promotions`, and hides unpublished/confidential items automatically from `publicSite.navigation`.
- **Hierarchy & Security Validation:** Supports up to 1 nested child level (`parent_client_id`), rejects circular nesting and reserved/javascript URLs (`SafeDestination`), and enforces `_blank` -> `rel="noopener noreferrer"`.
