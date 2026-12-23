# End-to-End Business Workflow & Test Coverage (Phase 09O)

Automated end-to-end coverage lives in [`tests/Feature/Phase09oContactEnquiryTest.php`](../tests/Feature/Phase09oContactEnquiryTest.php) (`6` comprehensive Pest feature tests, `365` assertions) and [`resources/js/tests/contact-enquiry.test.tsx`](../resources/js/tests/contact-enquiry.test.tsx) (`3` Vitest UI/accessibility tests).

## Verified End-to-End Workflows (Automated & Browser QA)
- **Workflow A — General Enquiry**: Tested submission, unique `VVM-...` reference, `/contact/thank-you` confirmation, `New` initial status, CRM detail, notifications, and status history.
- **Workflow B — Service & Multi-Service Enquiry**: Tested `/contact?service=digital-marketing` preselection, overriding selected services to `[Branding, N-HOUSE PR & PUBLIC RELATIONS]`, `enquiry_service` pivot persistence (`is_primary = true`), INR budget bounds (`100000.00–249999.99`), and preserved `initial_context`.
- **Workflow C — Industry Contextual Enquiry**: Verified `/industries/real-estate` CTA links to `/contact?industry=real-estate` and preselects Real Estate cleanly.
- **Workflow D — Portfolio Contextual Enquiry**: Verified published project context banner & non-disclosure of confidential/draft portfolio slugs (`confidential-stealth-launch`).
- **Workflow E — Film Promotion Enquiry**: Verified `/film-promotions` contextual launch (`?type=film_promotion&service=film-entertainment-promotions`), past release date acceptance (`2025-11-14`), phone-only contact skipping customer acknowledgement cleanly, full `FilmEnquiryDetail` persistence, zero auto-created public `FilmCampaign` records, and zero confidential leakage into email templates/subjects.
- **Workflow F — Partnership Enquiry**: Verified `business_partnership` classification + HTTPS website URL validation without auto-creating any `Partner` record.
- **Workflow G — Idempotency & Duplicate Protection**: Verified same-token replay returns existing `enquiry_reference` with 1 row & 1 job dispatch; conflicting payload reuse throws validation error; fresh token enables subsequent legitimate submissions.
- **Workflow H — Transaction Rollback & Mail Failure Resilience**: Verified simulated `FilmEnquiryDetail` failure rolls back the full transaction cleanly; verified simulated SMTP failure marks `EnquiryNotification` `failed` while preserving the `Enquiry` and allowing safe admin retry without creating duplicates.
- **Workflow I — Full CRM Lifecycle**: Verified guest `302 -> /admin/login` protection, CRM detail inspection, admin assignment, `new -> contacted -> qualified -> proposal_sent -> negotiation -> won` pipeline transitions, status/assignment history, and live `/admin/crm` analytics updates.
