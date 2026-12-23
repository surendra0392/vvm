# Global Settings Architecture

**Schema Registry:** `App\Support\Settings\SettingsSchema`  
**Service:** `App\Services\Settings\SettingsService`  
**Controllers:** `App\Http\Controllers\Admin\Settings\WebsiteSettingsController`, `SeoSettingsController`  
**Groups (`App\Enums\SettingGroup`):** `company`, `branding`, `social_media`, `website`, `seo`, `enquiries`, `analytics`, `privacy`, `system` (`settings_check_9` constraint updated in migration `2026_12_16_000002`).

## Core Security & Governance Rules
1. **Strict Allowlisted Keys:** `SettingsService::updateGroup()` validates every submitted key against `SettingsSchema::definitions()`, rejecting unknown or non-editable (`editable => false`, such as locked brand palette colors and typography) keys.
2. **Granular Authorization:** Enforces per-key permissions (`settings.update`, `settings.branding.update`, `settings.notifications.update`, `settings.analytics.update`, `settings.privacy.update`, `settings.system.update`, `seo.update`, `seo.indexing.manage`), with `[Confirmed::class, 'throttle:admin-security']` on sensitive configuration changes.
3. **Cache & Audit:** Settings reads cache under `settings.bundle` and `settings.public` (`PublicCacheInvalidator`), busting immediately on updates while recording redacted audit logs (`Audit::recordModel()` — redacting measurement IDs, pixel IDs, and verification tokens).
