# Enquiry Privacy, Consent Evidence & Retention (Phase 09O)

## Affirmative Privacy Acknowledgement
- `PrivacyAcknowledgement.tsx` renders an unchecked-by-default required checkbox with configurable editable copy (`I have read the Privacy Policy and understand that Visual Vibe Media will use the information I provide to respond to my enquiry.`).
- Submissions do not subscribe prospects to marketing lists and collect zero unnecessary sensitive identifiers (no IP address column on `enquiries`, no government IDs, no financial/bank numbers, no browser fingerprinting).
- Server persistence stores `privacy_consent_at` (UTC), `consent_version` (`2026-12-draft-v1` initialized in `settings.enquiries.consent_version`), and `privacy_evidence` (`acknowledged`, `policy_available`, `source_page`, `recorded_at_utc`, `elapsed_seconds`).

## Privacy Policy Availability & Production Blocker Status
- `PublicContactResolver::resolvePrivacyNotice()` checks live `Route::has('public.privacy-policy')` and published `pages.slug = 'privacy-policy'`.
- While legal pages remain in `draft` (assigned to Phase 09P), `privacy.available` is `false` and `privacy.is_draft_notice` is `true`, and the UI honestly notes that the Privacy Policy document awaits final publication approval. **Unapproved legal text remains a mandatory launch blocker before production lead collection.**

## Cache, Confirmation & Retention Boundaries
- `GET /contact/thank-you` sets `X-Robots-Tag: noindex, nofollow`, `Cache-Control: no-store, private`, is listed in `HandleInertiaRequests::$withoutSsr`, and renders only non-PII receipt tokens (`enquiry_reference`, `enquiry_type`, `submitted_at`, `email_acknowledgement_status`).
- Rejected spam/honeypot/invalid payloads do not persist personal data to the database.
- Retention schedules (automated closure, archival, and anonymization windows) still require formal business legal approval before production automation (see [Data Retention](DATA_RETENTION.md)).
