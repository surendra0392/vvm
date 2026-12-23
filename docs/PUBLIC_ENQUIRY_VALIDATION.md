# Public Enquiry Validation Rules (Phase 09O)

All submission validation is enforced authoritatively inside `App\Services\Crm\PublicEnquirySubmissionService::submit()` and `App\Http\Controllers\Public\PublicEnquiryController::store()`. Client-side validation inside `EnquiryForm.tsx` assists usability only and never acts as a security boundary.

## Core Validation Rules
- **Visitor Contact Requirements**:
  - `full_name`: required trimmed plain text (`min:2`, `max:255`), rejecting `\r`/`\n` (header-injection guard) while welcoming international Unicode characters, spaces, apostrophes, and hyphens.
  - `email`: nullable RFC email (`max:255`), rejecting `\r`/`\n`, normalized lowercase.
  - `phone`: nullable trimmed phone (`max:40`), allowed characters `[0-9+\-\s()]`, validated to contain 7–15 numeric digits (`+91` default UX hint without locking out international numbers).
  - **Cross-field contact rule**: At least ONE of `email` or `phone` is required via `$validator->after(...)`.
  - **Preferred Contact Method rule**: `preferred_contact_method = email` requires a valid `email`; `phone` or `whatsapp` requires a valid `phone`.
- **Conditional Type Isolation & Stripping**:
  - Before database writes, unrelated fields outside the validated `enquiry_type` are stripped so crafted payloads containing hidden cross-type fields cannot contaminate CRM records.
  - Published service IDs (`service_ids` / `service_id`) and industry IDs (`industry_id`) are verified strictly against `Service::published()` and `Industry::published()`.
  - Film enquiries validate `language`, `genre`, `film_status`, `release_type`, `selected_stages`, `selected_requirements`, and allow past/future/null `release_date`.
  - Partnership enquiries validate `collaboration_type` against `EnquiryFormSchema::collaborationTypes()` and restrict `website_url` via `SafeDestination::external()` (`https://` only).
- **Security & Mass-Assignment Protection**:
  - `PublicEnquiryController::store()` uses an explicit `$request->only([...])` allowlist and never passes `status`, `priority`, `assigned_admin_id`, `contacted_at`, `qualified_at`, or `closed_at`.
  - `source_page` is validated via `SafeDestination::internal()`.
  - `message` (`min:10`, `max:10000`) and all text fields are plain-text normalized (`sanitizePlainText()`), stripping `\0` and normalizing line breaks without permitting executable HTML/scripts.
  - `privacy_consent` requires `required|accepted` with non-empty `consent_version`.
