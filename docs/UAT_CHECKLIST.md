# User Acceptance Testing (UAT) & Pre-Launch Sign-Off Checklist

Must be signed off on the staging/production environment by the Visual Vibe Media product owner before flipping `seo.allow_indexing = true`.

## 1. Public Website & Content Accuracy
- [ ] Verify Homepage (`/`), About (`/about`), Services (`/services` + 9 details), Industries (`/industries` + 6 details), Our Work (`/portfolio`), Film Promotions (`/film-promotions`), and Contact (`/contact`) render without visual clipping across desktop (`1440px`), tablet (`768px`), and mobile (`390px`).
- [ ] Confirm `/services/film-entertainment-promotions` cleanly `301` redirects to `/film-promotions`.
- [ ] Confirm approved light/dark logos, crisp favicon, default `1200x630` OG share image, and licensed `Montserrat`/`Poppins` webfonts render with zero broken image states.
- [ ] Confirm verified company phone, WhatsApp link, physical address, working hours, and official social URLs in `/admin/settings/company` reflect accurately in header/footer/Contact JSON-LD.
- [ ] Confirm `/privacy-policy` and `/terms-and-conditions` contain counsel-approved final text and are **Published**.
- [ ] Verify only genuine client portfolio projects (`is_demo = false`), verified metrics, and approved client/testimonial records are published.

## 2. Enquiry, Email & CRM End-to-End Flow
- [ ] Submit one General Enquiry, one Service Enquiry, one Film Promotion Enquiry (`film_details`), and one Business Partnership Enquiry on `/contact`.
- [ ] Confirm `/contact/thank-you` displays a unique `VVM-YYYYMMDD-*` reference number and cannot be indexed (`noindex, nofollow`).
- [ ] Confirm customer acknowledgement email and internal admin notification email actually arrive via production SMTP (not `log`) and clean SPF/DKIM/DMARC headers pass.
- [ ] Verify each test enquiry in `/admin/enquiries`, assign to a Lead Manager, transition Kanban status in `/admin/pipeline`, log an internal note + follow-up, and archive/close the UAT test leads after sign-off.

## 3. Administration Security, CMS & SEO Gate
- [ ] Verify primary Super Admin account provisioned via `php artisan admin:provision` has TOTP 2FA enrolled + recovery codes stored offline in a secure password manager, with zero demo `@vvm-demo.example.test` accounts present.
- [ ] Confirm `VVM_ALLOW_DEMO_SEED=false`, `VVM_DESIGN_SHOWCASE=false`, `APP_DEBUG=false`, and `/dev/design-system` returns `404`.
- [ ] Create/edit a draft section -> submit editorial review -> approve -> schedule 2 minutes ahead -> confirm `schedule:run` publishes automatically and invalidates public cache.
- [ ] Verify Google Search Console & Bing verification `<meta>` tags, optional consent-gated GA4/GTM/Pixel (verify **0 tracking beacons fire prior to Accept Consent**!), `/sitemap.xml`, and `/robots.txt`.
- [ ] Final step: confirm recent password in `/admin/seo/sitemap-robots` and enable `seo.allow_indexing = true`.
