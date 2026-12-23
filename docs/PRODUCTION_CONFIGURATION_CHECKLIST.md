# Production Configuration & Launch Readiness Checklist

Items verified technically complete in code vs external prerequisites requiring client sign-off and production credentials prior to public launch:

## Technical & Architectural Foundations Verified
- [x] Role-gated SEO administration (`/admin/seo*`), global settings (`/admin/settings/*`), multi-menu navigation draft/publish workflow (`/admin/settings/navigation`).
- [x] Dynamic `/sitemap.xml` (`200`, `application/xml`), environment-aware `/robots.txt`, `X-Robots-Tag`, canonical policy, Film Promotions `/film-promotions` deduplication, and automatic `301` redirect creation on published slug changes.
- [x] Strict public/private settings isolation, consent-gated analytics engine (zero tracking prior to consent), and immutable Privacy Policy revision tracking on enquiries.

## External / Client Launch Blockers (Do Not Auto-Enable Before Completion)
1. **Legal Counsel Sign-Off & Publication:** Finalize and publish approved legal copy for `/privacy-policy` and `/terms-and-conditions` (required before production public enquiry forms allow submission when `require_published_privacy_policy_in_production = true`).
2. **Confirmed Business Details (`/admin/settings/company`):** Enter confirmed phone number, WhatsApp Business number, physical studio address, business hours, and verified social media URLs.
3. **Final Approved Brand Assets (`/admin/settings/company` -> Logos & Favicon):** Upload final light/dark logos, footer/email logos, crisp favicon, and default Open Graph social share image (`1200x630`+) as public active assets.
4. **Production Mail & Queue Workers (`/admin/settings/email` + `.env`):** Configure production SMTP credentials, verified domain SPF/DKIM/DMARC, supervisor-managed `php artisan queue:work` + cron `schedule:run`, set `enquiries.recipient_email`, and run an authorized test verification email.
5. **Cloudflare R2 / Production Storage & Domain Config:** Configure `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://visualvibemedia.in`, `TRUSTED_HOSTS`, HTTPS TLS, and R2 credentials if off-host delivery is used.
6. **Search Console & Optional Analytics (`/admin/seo/defaults` & `/admin/settings/analytics`):** Add Google/Bing verification tokens, authorized GA4/GTM/Meta IDs if approved, review consent banner settings, and publish all core public pages (`about`, `services`, `industries`, `portfolio`, `film-promotions`, `contact`) alongside genuine client projects.
7. **Final Super Admin Indexing Unlock (`/admin/seo/sitemap-robots`):** Explicitly confirm recent password and enable `seo.allow_indexing = true` ONLY after steps 1–6 pass production verification.
