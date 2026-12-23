# Application Security Audit Report (Phase 10A)

Evaluates Visual Vibe Media against OWASP Top 10 categories, authentication/session boundaries, media isolation, dependency advisories, and production HTTP security header readiness.

## 1. Authentication, Session & RBAC Controls

| Control Area | Verification Evidence & Status |
| --- | --- |
| **Separate Guard & Identity** | Dedicated `Admin` model, `admins` table, `admin` guard & broker; public user registration/auth disabled (`VERIFIED PASS`). |
| **Session Lifecycle & Revocation** | `AdminSessionRequired` enforces SHA-256 `session_digest` lookup against `admin_sessions`, rejects remember-me tokens (`viaRemember()`), enforces independent `idle_minutes` (`120`) and `absolute_minutes` (`720`), rotates session ID at sign-in, and revokes sessions immediately upon suspension/soft-delete (`VERIFIED PASS`). |
| **Two-Factor Authentication & Throttling** | TOTP 2FA required (`super-admin`, `administrator`), recovery code rotation guarded by `AdminPasswordConfirmed` (`900s` window), rate limiters enforced on login (`5/min` account+IP, `30/min` IP), challenge (`5/min`), reset (`3/15min`), confirmation (`5/min`), security mutations (`15/min`), and public enquiries (`5/min`, `20/hr`) (`VERIFIED PASS`). |
| **Password Confirmation Return Mapping** | Fixed `AdminPasswordConfirmed` (`FIXED AND VERIFIED`) so `admin.seo.*`, `admin.settings.email.*`, and `admin.settings.analytics.*` return admins directly back to the triggering settings workflow after password verification. |
| **Independent Server-Side RBAC** | `8` roles / `109` permissions enforced via `AdminPermission` middleware and policies (`viewer` has `0` write permissions; `seo.indexing.manage` & `settings.analytics.update` restricted and password-confirmed) (`VERIFIED PASS`). |

## 2. HTTP Security Headers, Proxy Trust & CSP Readiness

| Hardening Control | Status & Implementation Details |
| --- | --- |
| **Global HTTP Security Headers** | Implemented [`ApplySecurityHeaders`](../app/Http/Middleware/ApplySecurityHeaders.php) (`FIXED AND VERIFIED`): emits `X-Content-Type-Options: nosniff`, `X-Frame-Options` (`DENY` admin / `SAMEORIGIN` public), `Referrer-Policy` (`no-referrer` admin / `strict-origin-when-cross-origin` public), and restrictive `Permissions-Policy` across public, admin, and error responses. |
| **Production HSTS** | Emits `Strict-Transport-Security: max-age=31536000; includeSubDomains` automatically **only when** `app()->isProduction() && $request->isSecure()` and `SECURITY_HSTS_ENABLED=true` (`FIXED AND VERIFIED` in `Phase10aProductionReadinessTest`). |
| **Content Security Policy (CSP)** | Enforces `default-src 'self'`, `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`, zero `'unsafe-eval'`, zero `'unsafe-inline'` in `script-src`, dynamic R2/S3 media origin inclusion, YouTube/Vimeo embed framing (`frame-src`), and consent-gated analytics domains when `! Vite::isRunningHot()`. Verified in headless Chrome `158` & Edge `159` with **`0` CSP violations** (`FIXED AND VERIFIED`). |
| **Host Spoofing & Reverse Proxy Trust** | Configured configurable `TRUSTED_HOSTS` (`bootstrap/app.php`) + `TRUSTED_PROXIES` (`AppServiceProvider::boot()` via `TrustProxies::at(...)`); verified untrusted hosts return `400` in production simulation while trusted canonical hosts succeed (`FIXED AND VERIFIED`). |

## 3. Input Validation, XSS, File Uploads, CRM & Dependencies

- **HTML/XSS & Rich Text:** Zero `dangerouslySetInnerHTML`, zero `eval()`, zero raw SQL string interpolation. Server-side `RichTextSanitizer` (`DOMDocument`) strips scripts, SVG, iframes, and unsafe schemes, and React renders AST nodes declaratively (`VERIFIED PASS`).
- **Media Upload & File Delivery:** `MediaService::validateUploadedFile()` enforces `finfo` magic-byte inspection, raster decoding (`getimagesize()`), double-extension blocking (`.php.jpg`, `.svg`, `.html`), and SHA-256 checksums. [`MediaAssetDetailController::serveFile()`](../app/Http/Controllers/Admin/MediaAssetDetailController.php) now serves non-image/non-video documents (`.pdf`, `.doc*`, `.ppt*`) strictly with `Content-Disposition: attachment`, sanitized filenames, and `Content-Security-Policy: sandbox` (`FIXED AND VERIFIED`).
- **Public Enquiry Hardening:** Strict allowlist in `PublicEnquiryController`, cryptographic submission timing tokens, honeypot filtering, idempotent deduplication, CRM CSV formula neutralization (`=`, `+`, `-`, `@`), and no admin PII in notifications (`VERIFIED PASS`).
- **Dependency Vulnerabilities:** Patched **34 upstream CVEs across 7 Symfony packages** (`v8.2.1 -> v8.2.2` via `composer update "symfony/*"`); both **`composer audit`** (`0` advisories) and **`npm audit`** (`0` vulnerabilities) report zero known advisories (`FIXED AND VERIFIED`).
- **Workspace Hygiene:** Removed stray untracked 0-byte `firebase-debug.log` and excluded it in `.gitignore` (`FIXED AND VERIFIED`).
