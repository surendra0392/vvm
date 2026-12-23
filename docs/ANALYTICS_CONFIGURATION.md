# Analytics Configuration

**Admin Routes:** `GET /admin/settings/analytics`, `PATCH /admin/settings/analytics` (`[Confirmed::class, 'throttle:admin-security']`)  
**UI:** `resources/js/pages/admin/settings/analytics.tsx`  
**Frontend Engine:** `resources/js/lib/analytics-tracker.ts`  
**Permission:** `settings.analytics.update` (GTM container ID restricted strictly to `Super Administrator`)

## Safeguards & Privacy Boundaries
- **Disabled by Default:** `analytics.enabled = false`, `analytics.require_consent = true`, and all provider IDs stay `null` until explicitly authorized. When disabled, `SettingsService::publicAnalyticsConfig()` strips provider IDs (`ga4_id: null`, `gtm_id: null`, `meta_pixel_id: null`).
- **Strict Format Validation:** Rejects raw `<script>` tags or arbitrary HTML. Enforces exact patterns:
  - GA4 Measurement ID: `^G-[A-Z0-9]{6,20}$`
  - GTM Container ID: `^GTM-[A-Z0-9]{5,15}$` (`Super Administrator` only)
  - Meta Pixel ID: `^[0-9]{8,22}$`
- **PII & Preview Protection:** `sanitizeAnalyticsPayload()` strips email/phone/message keys before sending events; preview routes (`previewMode = true`), `/admin/*`, and sessions without granted consent initialize zero external scripts.
- **Deduplication & Allowlist:** Only events listed in `analytics.allowed_events` (`page_view`, `service_detail_view`, `industry_detail_view`, `portfolio_project_view`, `film_promotions_view`, `enquiry_cta_click`, `enquiry_form_start`, `enquiry_submission_success`, `contact_email_click`, `contact_phone_click`, `whatsapp_contact_click`) execute, with deduplication tokens preventing duplicate firing on rerenders.
