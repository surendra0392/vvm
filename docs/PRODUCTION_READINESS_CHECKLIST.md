# Production Readiness Checklist (Phase 10A)

Distinguishes **verified application controls** from **pending client deliverables** and **pending deployment infrastructure**.

## A. Application Controls (VERIFIED PASS / FIXED AND VERIFIED)
- [x] **Security Headers, CSP, HSTS, Host & Proxy Trust:** Global `ApplySecurityHeaders`, CSP (`0` violations), HTTPS-gated HSTS, `TRUSTED_HOSTS` (`400` on forged host), and `TRUSTED_PROXIES` forwarding configured and tested.
- [x] **Zero Dependency Advisories:** `composer audit` (`0` advisories after Symfony `v8.2.2` patch) and `npm audit` (`0` vulnerabilities).
- [x] **Authentication, 2FA, Session & RBAC:** Separate `admin` guard, `AdminSession` registry, `2FA` on `super-admin`/`administrator`, `AdminPasswordConfirmed` return-route fixes, and `8`-role / `109`-permission isolation verified.
- [x] **Media Isolation & R2 Configurability:** `64/64` assets & WebP sets intact (`vvm:integrity:check --strict-media`), PDF downloads hardened (`attachment` + `CSP: sandbox`), `MEDIA_PRIVATE_DISK`/`MEDIA_PUBLIC_DISK` parameterized.
- [x] **Error Handling & SSR Isolation:** Branded `403`, `404`, `419`, `429`, `500`, `503` templates verified; `/admin/*` & `/contact/thank-you` excluded from SSR (`0` React `#419` errors); public SSR `<h1>` + canonical + JSON-LD verified across all `23` routes.
- [x] **Demo Isolation & Layer 1 Seeding:** Clean `visual_vibe_media` database (`0` fake/demo rows); `DemoSeedingGuard` forbids demo seeding in production.

## B. Pending Client Inputs (`PENDING CLIENT INPUT`)
- [ ] Approved & published **Privacy Policy** (`/privacy-policy`) and **Terms & Conditions** (`/terms-and-conditions`).
- [ ] Confirmed studio **telephone number**, **WhatsApp Business number**, **physical address**, **business hours**, and official **social URLs** entered in `/admin/settings/company`.
- [ ] Final vector/raster **light/dark/footer/email logos**, **favicon**, and **`1200x630` Open Graph image** uploaded as public active assets.
- [ ] Licensed **`Montserrat` & `Poppins` `.woff2`** webfonts installed in `resources/fonts/`.
- [ ] Client-approved **genuine portfolio projects** (`is_demo = false`), **verified metrics**, **approved client logos/testimonials**, **film campaigns**, and publication sign-off for remaining draft pages (`about`, `services`, `industries`, `portfolio`, `film-promotions`, `contact`).

## C. Pending Deployment Configuration (`PENDING DEPLOYMENT CONFIGURATION`)
- [ ] Server PHP `8.4`, MySQL `8.4 LTS`, Node `24 LTS` (`inertia:start-ssr`), Supervisor queue worker (`queue:work database`), cron (`schedule:run`), HTTPS TLS, `.env` secrets (`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `TRUSTED_HOSTS`, `TRUSTED_PROXIES`).
- [ ] Production **SMTP** (`MAIL_MAILER=smtp`) with domain SPF/DKIM/DMARC & `enquiries.recipient_email` + live `AuthorizedSystemTestMail` verification.
- [ ] Optional **Cloudflare R2** (`MEDIA_PUBLIC_DISK=s3` + credentials) and **Google/Bing Search Console** verification codes + optional consent-gated **GA4/GTM/Meta Pixel** IDs.
- [ ] **Firefox / WebKit / Real Safari & iOS + Manual Screen-Reader UAT** ([`UAT_CHECKLIST.md`](UAT_CHECKLIST.md)).
- [ ] **Final Release Action:** Confirm password in `/admin/seo/sitemap-robots` and enable `seo.allow_indexing = true` ONLY after all items in Sections B & C pass.
