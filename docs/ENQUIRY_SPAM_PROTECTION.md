# Enquiry Spam Protection & Abuse Controls (Phase 09O)

Visual Vibe Media defends `POST /enquiries` with layered, non-invasive controls without third-party trackers or unconfigured CAPTCHAs:

1. **Laravel CSRF Protection**: Preserved in full on web middleware with no exemptions for `POST /enquiries`.
2. **Named Multi-Tier Rate Limiting (`throttle:public-enquiry`)**: Configured in `config/site.php` (`enquiry_limits`) and registered in `AppServiceProvider::boot()` applying per-minute (`5/min` default) and per-hour (`20/hr` default) limits keyed cleanly by request IP + session hash. Bursts return HTTP `429` with a non-revealing generic retry message.
3. **Accessible Honeypot (`website_hp` / `honeypot`)**: Positioned off-screen with `aria-hidden="true"`, `tabIndex={-1}`, and `autoComplete="new-password"` so screen readers, assistive tech, and ordinary password managers skip it cleanly while automated form-filling bots trigger server-side validation rejection (`max:0`).
4. **HMAC Session-Bound Form Issuance (`EnquirySubmissionTokenService`)**: `GET /contact` issues an HMAC-SHA256 signed token containing `{jti, iat, sid: sha256(session_id)}` (never exposing raw session IDs or PII). Expired (> 12h), future-dated, tampered, or cross-session tokens fail validation cleanly. Fast legitimate human submissions are recorded via `privacy_evidence.elapsed_seconds` without blocking legitimate users with arbitrary timers.
5. **CAPTCHA Readiness**: `config('site.enquiry_captcha_provider')` reserves the future slot (e.g. Cloudflare Turnstile) without pretending third-party verification is enabled when credentials are absent.
6. **Header & URL Safety**: Rejects `\r`/`\n` in `full_name` and `email`, enforces HTTPS on `website_url` via `SafeDestination::external()`, and restricts `source_page` via `SafeDestination::internal()`.
