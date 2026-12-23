# Public Settings Allowlist

**Enforcement:** `App\Models\Setting::PUBLIC_KEYS` + `App\Services\Settings\SettingsService::publicBundle()` + `App\Services\PublicContent\PublicSiteDataService::resolve()`

## Leakage Prevention Guarantees
- Only keys explicitly listed in `Setting::PUBLIC_KEYS` (`is_public = true` and schema-validated) are eligible for the shared `publicSite` Inertia payload.
- **Strictly Excluded from Public Payloads (`publicSite`):**
  - Internal notification recipients (`enquiries.recipient_email`, `sender_email`, `reply_to_email`, delivery flags)
  - Mail/SMTP/queue infrastructure configuration or secrets
  - Internal lead qualification config (`enquiries.default_priority`)
  - Unpublished or locked admin/system switches (`seo.allow_indexing`, `seo.robots_custom_rules`, `system.*`)
  - Analytics provider IDs when `analytics.enabled === false` (`SettingsService::publicAnalyticsConfig()` emits `ga4_id: null`, `gtm_id: null`, `meta_pixel_id: null` while disabled)
  - Any `MediaAsset` referenced by `branding.*` or `seo.*` that is `Private`, `PendingImport`, or `Archived` (strictly filtered to `null`).
