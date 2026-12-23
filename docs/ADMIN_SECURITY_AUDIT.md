# Visual Vibe Media — Administration Security Audit (Phase 09E.1)

**Audit Date:** December 2026  
**Scope:** Complete route inventory (183 routes: 181 admin, 2 public/health), authentication, RBAC, IDOR, media confidentiality, rich text XSS defense, CSV export safety, secrets hygiene, and public serialization security.

## 1. Route Security Verification
Automated inspection of all 181 `admin/*` routes confirmed:
- **Noindex & Private Cache Headers:** `PreventAdminIndexing` is globally registered in `bootstrap/app.php` and verified returning `X-Robots-Tag: noindex, nofollow` and `Referrer-Policy: no-referrer` on all admin endpoints.
- **Guard & Session Enforcement:** 100% of non-guest admin routes enforce `AdminSessionRequired` (checking the dedicated `admin` guard, rejecting `viaRemember()`, validating `admin_sessions` digest, checking account `Active` status, and enforcing idle/absolute timeouts).
- **Mandatory Two-Factor Enforcement:** 100% of post-login admin routes enforce `AdminTwoFactorRequired` for privileged roles.
- **Permission Middleware & Controller Authorization:** Fixed baseline P0 permission mismatches (`admins.manage` -> `administrators.*`, `roles.manage` -> `roles.*`, `permissions.assign`). All 102 granular permissions map cleanly to routes and controllers.
- **Recent Password Confirmation:** Sensitive governance mutations (`POST/PATCH administrators`, `revoke-sessions`, `password-reset`, `POST/PATCH/DELETE roles`, password/2FA/session actions) require `AdminPasswordConfirmed`.
- **HTTP Verb & CSRF Safety:** Zero state-changing `GET` routes exist. All mutations use `POST`, `PUT`, `PATCH`, or `DELETE` with CSRF validation and `->block()` concurrency protection.
- **SSR Exclusion:** `HandleInertiaRequests::withoutSsr()` excludes all `admin` and `admin/*` paths so protected administration props never pass through the Node SSR runtime.

## 2. Insecure Direct Object Reference (IDOR) Controls
Verified via automated tests (`Phase09e1GovernanceAndSecurityTest`):
- Nested `PageSection` updates/deletes verify `$section->page_id === $page->id` (`404` on cross-parent ID).
- Nested `ProjectMetric` verify/revoke/delete verify `$metric->portfolio_project_id === $project->id` (`404`).
- Nested `FilmCampaignStage` / `FilmCampaignActivity` / `FilmCampaignMetric` mutations verify `$child->film_campaign_id === $campaign->id` (`404`).
- Nested `EnquiryNote` / `EnquiryFollowUp` / `EnquiryProposal` mutations verify parent `$enquiry->id` ownership (`404`).
- `AdminNotification` read/unread mutations strictly verify `$notification->admin_id === $admin->id` (`404`).

## 3. Publication Privacy Overrides
`PublicContentResolver` enforces live privacy overrides regardless of historical published revision snapshots:
- Confidential or demo `PortfolioProject` records are immediately excluded even if previously published.
- Private or demo `FilmCampaign` records, `distribution_notes`, and non-public activities never serialize publicly.
- Withdrawing `Client` or `Partner` logo publication approval immediately excludes logos and client attribution.
- Withdrawing `Testimonial` approval or editing testimonial quote text invalidates consent and excludes the testimonial.
- Revoking `ProjectMetric` or `FilmCampaignMetric` verification immediately removes the metric from public projections.
- Switching a `MediaAsset` to `Private` or `Archived` immediately deletes its physical `public_delivery` file on disk and returns `null` from `resolveMediaDescriptor()`.

## 4. Private Media & Upload Hardening
- `MediaService::upload()` enforces real `finfo` MIME inspection, magic-byte / `getimagesize` verification for images, maximum 25 MB size, extension-to-MIME allowlist, and explicit rejection of `.svg`, `.php`, `.html`, `.js`, and double-extension filenames.
- All originals are stored privately on the `local` disk (`storage/app/private`). Only explicitly `Public` + `Active` assets receive a synced `public_delivery` copy on `public` disk.
- `MediaService::canAdminAccessAsset()` enforces parent record confidentiality: general `media.view` permission CANNOT download private CRM enquiry/proposal attachments, confidential portfolio media, or private campaign files unless the administrator also holds the parent module permission (`enquiries.view`, `portfolio.view`, `film-campaigns.view`). Verified by automated test returning `403`.

## 5. Rich Text & Input Security
- `RichTextSanitizer` runs server-side DOM allowlist sanitization on every write and re-validates on publication, stripping `<script>`, `<iframe>`, `<svg>`, inline event handlers (`on*`), `javascript:`/`data:` URLs, arbitrary styles, and ungoverned external `<img>` URLs.
- Zero occurrences of `dangerouslySetInnerHTML` exist anywhere in `resources/js/**`. Both admin previews and future public pages render structured AST nodes via `RichTextRenderer`.
- CSV exports (`EnquiryDomainService::exportCsv`) require `enquiries.export` and neutralize spreadsheet formula injection (`=`, `+`, `-`, `@`, tab, CR) by prefixing `'`.

## 6. Secrets, Credentials & Privacy Hygiene
- `.env` is verified Git-ignored (`.gitignore:15`).
- Zero SMTP passwords, R2 keys, database passwords, or TOTP secrets appear in source files, Inertia shared props, or audit payloads (`AuditPayload` explicitly allowlists safe keys and strips `password`, `email`, `smtp_password`, etc.).
- Local dev database retains `0` seeded admin accounts (administrators must be provisioned explicitly via `php artisan admin:provision` or authorized Super Admin creation).
- External production legal copy (Privacy Policy, Terms & Conditions, Data Retention Schedule) remains flagged in the External Dependency Register for project owner sign-off before production launch.
