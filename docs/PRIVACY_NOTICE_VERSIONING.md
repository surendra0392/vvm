# Privacy Notice Versioning & Enquiry Audit Evidence

**Integrations:** `App\Services\PublicContent\PublicContactResolver` & `App\Services\Crm\PublicEnquirySubmissionService`  
**Storage Columns (`enquiries`):** `privacy_consent_at`, `consent_version`, `privacy_evidence` (JSON)

## Notice Resolution & Immutable Capture
1. When `pages.slug = 'privacy-policy'` has an active published revision (`published_revision_id`), both `PublicContactResolver` and `PublicEnquirySubmissionService` resolve the exact notice version (`privacy-policy:v{revision_number}` or admin-configured consent version) and link `/privacy-policy`.
2. While `privacy-policy` remains `draft`, fallback version (`enquiries.consent_version` -> `privacy.consent_version`, e.g. `2026-12-draft-v1`) is recorded safely without exposing a broken `/privacy-policy` URL.
3. On every enquiry persisted through `POST /enquiries`, `PublicEnquirySubmissionService` captures `privacy_evidence` immutably containing:
   - `privacy_policy_page_id`
   - `privacy_policy_revision_id`
   - `privacy_policy_version`
   - `privacy_policy_published_at`
   - `policy_available`, `acknowledged`, `source_page`, `recorded_at_utc`
4. **Production Safety Gate:** `privacy.require_published_privacy_policy_in_production` (`true` by default) blocks live public `POST /enquiries` submission in `production` with a validation error if no approved Privacy Policy revision is published.
5. Repurposing or publishing a newer Privacy Policy revision never mutates historical `enquiries.consent_version` or `enquiries.privacy_evidence`.
