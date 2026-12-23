# Public Enquiry Architecture (Phase 09O)

## Authoritative Unified Entry Point
All visitor-facing enquiry channels converge onto a single backend pipeline:
- **Public page**: `GET /contact` (`public.contact.show`)
- **Submission endpoint**: `POST /enquiries` (`public.enquiries.store`, protected by Laravel CSRF middleware and `throttle:public-enquiry`)
- **Session-bound confirmation**: `GET /contact/thank-you` (`public.contact.thank-you`)

No competing `public_enquiries` table or separate submission endpoints are used; every valid submission persists directly into the Phase 09B/09I/09O `enquiries` CRM schema via `App\Services\Crm\PublicEnquirySubmissionService`.

## Architectural Flow
1. `PublicContactResolver::resolvePublic()` inspects allowlisted contextual parameters (`type`, `service`, `industry`, `project`, `campaign`, `source_page`, `utm_*`), validates them strictly against `published()` records, resolves controlled form options via `EnquiryFormSchema::forPublicFrontend()`, and issues a session-bound HMAC token + per-render ULID `idempotency_key` via `EnquirySubmissionTokenService`.
2. `EnquiryForm.tsx` maintains shared contact state across type switches, runs accessible non-blocking client validation (`role="alert"` error summary), strips unrelated conditional fields in `form.transform()`, locks duplicate clicks while pending, and submits to `POST /enquiries`.
3. `PublicEnquiryController::store()` verifies `submission_token`, passes an explicit field allowlist (ignoring `status`, `priority`, `assigned_admin_id`, etc.) plus `session_hash` and `elapsed_seconds` to `PublicEnquirySubmissionService::submit()`.
4. `PublicEnquirySubmissionService` executes validation, conditional stripping, idempotency replay checks, transactional persistence (`Enquiry`, `enquiry_service`, `FilmEnquiryDetail`, `EnquiryStatusHistory`, optional `EnquiryAssignmentHistory`, `ActivityLog`, and `EnquiryNotification` outbox rows), and post-commit dispatch of `AdminNotificationService` and queued mail jobs.
5. Only a minimal non-PII `public_enquiry_receipt` (`enquiry_reference`, `enquiry_type`, `submitted_at`, `email_acknowledgement_status`) is stored in session for the `303` redirect to `/contact/thank-you`.
