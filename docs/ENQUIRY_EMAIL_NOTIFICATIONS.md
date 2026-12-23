# Enquiry Email Notifications & Branded Templates (Phase 09O)

## Customer Acknowledgement (`EnquiryCustomerAcknowledgementMail`)
- **Subject**: `We've Received Your Enquiry | Visual Vibe Media`
- **From**: `config('mail.from')` (`info@visualvibemedia.in` — never spoofed as the visitor's email).
- **Content**: Branded Obsidian (`#0E0E0E`), Signature Gold (`#D9B978`), Ivory (`#FAF8F3`) HTML layout (`resources/views/emails/enquiry-customer-acknowledgement.blade.php`) with plain-text fallback (`enquiry-customer-acknowledgement-text.blade.php`), displaying escaped customer name, exact generated `enquiry_reference`, and `info@visualvibemedia.in`.
- **Security**: Strictly omits the visitor's message body, project budget, and confidential film titles/details, and promises no unapproved SLA callback time. Skipped (`STATUS_SKIPPED`) cleanly for phone-only submissions with no email address.

## Administrator Alert (`EnquiryAdminNotificationMail`)
- **Subject**: `New Film Promotion Enquiry — {REF}`, `New Project Enquiry — {REF}`, `New Partnership Enquiry — {REF}`, or `New Enquiry — {REF}`.
- **Recipients**: Resolved securely from `settings` (`enquiries.recipient_email`, `enquiries.notification_preferences.admin_emails`) plus active security-eligible admins holding `enquiries.view`, falling back to `config('site.email')`. Zero recipient lists or internal emails are exposed publicly via Inertia.
- **Content**: Includes only non-confidential classification (reference, type, service/industry if set, IST timestamp, and direct `/admin/enquiries/{id}` CRM link).

## Durable Outbox & Failure Resilience (`enquiry_notifications`)
- Every email creates a durable `EnquiryNotification` row inside the creation transaction (`dedupe_key` unique per enquiry+recipient).
- Queued jobs (`SendEnquiryCustomerAcknowledgementJob`, `SendEnquiryAdminNotificationJob`) dispatch strictly inside `DB::afterCommit()`, configure `$tries = 3` and `$backoff = [30, 120, 300]`, deduplicate if already `sent`/`skipped`, and record `failed_at` + truncated `last_error` in `failed()` without deleting or rolling back the persisted `Enquiry`.
- Authorized administrators can retry failed notifications safely from `/admin/enquiries/{enquiry}` (`POST /admin/enquiries/{enquiry}/notifications/{notification}/retry`) without duplicating leads.
