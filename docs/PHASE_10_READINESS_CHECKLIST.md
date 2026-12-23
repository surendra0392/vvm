# Phase 10 Production Preparation & Launch Readiness Checklist

Phase 09R is **development-complete**. Production deployment remains gated strictly on the client approvals, content assets, and infrastructure credentials listed below.

## 1. Development & Engineering Gates (Verified Complete)

- [x] **Gate 01 — Architecture & Monolith Integrity:** Clean Laravel 13 / PHP 8.4 / React 19 / Inertia 3 / TypeScript / Tailwind v4 build; strict public/admin separation; `0` PHPStan errors (`355` files), Pint clean, ESLint `0` warnings, Prettier clean, Vitest & Pest suites passing.
- [x] **Gate 02 — MySQL Schema & Seeding Discipline:** 67 tables, 123 FKs, 43 unique constraints, 20 migrations, Layer 1 [`FoundationSeeder`](../database/seeders/Foundation/FoundationSeeder.php) idempotent and non-destructive, `vvm:integrity:check --strict-media` passing cleanly on `visual_vibe_media`.
- [x] **Gate 03 — Security & RBAC Boundaries:** Dedicated `admin` guard, `AdminSession` revocation, TOTP 2FA on elevated roles, password-confirmed sensitive mutations, sanitized rich text, zero `viewer` write permissions, zero private media exposure (`64/64` assets verified), dynamic indexing lock (`seo.allow_indexing = false`).
- [x] **Gate 04 — Cross-Module Workflows:** Editorial review -> publish -> revision diff -> `301` slug redirect -> confidentiality withdrawal sitemap eviction -> transactional public enquiry -> DB queue worker email notifications -> CRM lead pipeline & client conversion verified end to end.
- [x] **Gate 05 — Clean Workspace Baseline:** Active `visual_vibe_media` database verified free of synthetic demo accounts, `DEMO-2026-*` enquiries, fake projects/campaigns/testimonials, and temporary test databases/servers.

## 2. Mandatory Phase 10 External Blockers (Client Sign-Off & Infrastructure)

Do **not** mark the application live until every item below is completed and verified in the target production environment:

1. **Provision Production Administrator (`php artisan admin:provision`):** Replace local development account setup with verified production Super Admin credentials and enforced 2FA enrollment.
2. **Client Legal Counsel Approval (`/privacy-policy` & `/terms-and-conditions`):** Finalize approved Privacy Policy and Terms & Conditions text, publish both pages via Admin CMS, and confirm `enquiries.require_published_privacy_policy_in_production = true`.
3. **Genuine Agency Visual Identity & Typography:**
   - Upload licensed `Montserrat` and `Poppins` `.woff2` fonts (`public/fonts/`) if custom webfont delivery is approved.
   - Upload final vector/raster primary logos (light/dark), footer/email logo, favicon, and default Open Graph social image (`1200x630`+) via `/admin/settings/company` and set active/public.
4. **Confirmed Business Contact & Social Profiles (`/admin/settings/company`):** Populate confirmed telephone number, WhatsApp Business number, physical studio address, business hours, and verified social media URLs.
5. **Genuine Portfolio, Case Studies, Campaigns & Testimonials:** Author and publish client-approved genuine projects (`is_demo = false`), metrics (`verified`), film campaigns (`is_demo = false`), and approved testimonials; never publish demo placeholders.
6. **Production Environment, Security & Delivery Infrastructure (`.env` + Server):**
   - `APP_ENV=production`, `APP_DEBUG=false`, HTTPS TLS certificate, canonical `APP_URL=https://visualvibemedia.in`, `TRUSTED_HOSTS`, `SESSION_SECURE_COOKIE=true`.
   - Production SMTP credentials (`MAIL_MAILER=smtp`) with verified domain SPF / DKIM / DMARC, `enquiries.recipient_email`, and verified test send (`AuthorizedSystemTestMail`).
   - Supervisor-managed persistent queue worker (`php artisan queue:work database --tries=3`) and system cron (`* * * * * php artisan schedule:run`).
   - Optional Cloudflare R2 / S3 credentials configured cleanly if external object storage is selected for `public_delivery` / `private_source`.
7. **Composer Security Patching (`composer audit`):** Evaluate and apply non-breaking upstream `symfony/*` security patch updates (`composer update symfony/*` + full Pest/PHPStan regression check) before public launch.
8. **Search Console Verification & Indexing Unlock (`/admin/seo/*` & `/admin/settings/analytics`):** Enter Google/Bing site verification tokens, configure optional consent-gated GA4/GTM/Meta Pixel IDs, publish remaining public pages (`about`, `services`, `industries`, `portfolio`, `film-promotions`, `contact`), and **only last** perform password-confirmed `seo.allow_indexing = true`.
