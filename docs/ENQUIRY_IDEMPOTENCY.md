# Enquiry Submission Idempotency & Duplicate Protection (Phase 09O)

## Two-Layer Duplicate Safeguard
1. **Per-Render Session-Scoped Idempotency Key (Web Form Submissions)**:
   - `PublicContactResolver` issues a fresh ULID `idempotency_key` alongside an HMAC-signed `submission_token` per `GET /contact` response.
   - `EnquiryForm.tsx` holds `idempotency_key` steady across network retries and disables the submit control while `form.processing` is true so accidental double-clicks or browser timeout retries reuse the same key.
   - `PublicEnquirySubmissionService` hashes `sha256("{session_hash}|{idempotency_key}")` into `enquiries.idempotency_key_hash` (backed by unique index `enquiries_idempotency_key_hash_unique`) and computes a deterministic canonical payload digest (`idempotency_payload_hash`).
   - **Equivalent retry/replay**: Returns the existing `enquiry_reference` and receipt DTO cleanly (`duplicate_replayed = true`) without inserting a second row or dispatching duplicate mail jobs — including under concurrent `UniqueConstraintViolationException` race recovery.
   - **Conflicting payload reuse**: Reusing the same `idempotency_key` with different enquiry details throws a safe `ValidationException` on `submission_token`.
2. **Legacy Direct-Call Rapid Duplicate Guard (No `idempotency_key`)**:
   - Direct internal/programmatic `submit()` calls without an `idempotency_key` retain the 10-minute same-contact (`email` or `phone`) identical-message SHA-256 duplicate guard preserved from Phase 09E.1.

## Legitimate Repeat Submissions
- Reloading `/contact` or clicking back issues a fresh `idempotency_key`, allowing a returning prospect using the same email address or phone number to submit distinct new project or film enquiries freely.
- Refreshing `/contact/thank-you` issues a harmless `GET` reading `public_enquiry_receipt` from session without re-submitting `POST /enquiries`.
