# Phase 09R Populated Demo Administration Browser QA Report

Verified in headless Google Chrome (`158.0.8127.109`) against an isolated populated demonstration MySQL database (`visual_vibe_media_demo` — created solely for QA and dropped cleanly afterwards) served over `http://127.0.0.1:8011` alongside `inertia:start-ssr`.

## 1. Authentication, TOTP 2FA & Public Isolation Summary

- **Real Login + TOTP 2FA Flow:** Authenticated as `demo.superadmin.01@vvm-demo.example.test` on `/admin/login` -> redirected cleanly to `/admin/two-factor-challenge` -> submitted live generated TOTP code -> landed on `/admin/dashboard`.
- **Console / Runtime Health:** **`0`** browser console errors, **`0`** uncaught JS exceptions, **`0`** failed HTTP `>= 400` responses across all 20 routes + public isolation verification.
- **Public Demo Isolation Check (`/portfolio`):** Verified rendered `/portfolio` public HTML with `24` `is_demo = true` projects present in the database still excluded every demo record (`containsDemoProjectText: false`).

## 2. Populated Administration Module Coverage (`1440x900` Desktop & `390x844` Mobile)

| Module Route | Final Path | Visible Rows / Cards | Desktop Overflow (`1440px`) | Mobile Overflow (`390px`) | Visual Review Notes |
| --- | --- | --- | --- | --- | --- |
| `/admin/dashboard` | `/admin/dashboard` | 9 KPI cards + alerts | `false` | `false` | Clean KPI alignment (`9` pages, `9` services, `6` industries, `24` projects, `12` campaigns, `64` assets, `121` enquiries, `12` admins, `8` roles), pending reviews & overdue CRM follow-ups rendered crisply. |
| `/admin/administrators` | `/admin/administrators` | `12` | `false` | — | Clean table rendering across all 8 roles. |
| `/admin/roles` | `/admin/roles` | `8` | `false` | — | All 8 RBAC roles displayed cleanly. |
| `/admin/pages` | `/admin/pages` | `9` | `false` | — | Core pages listed with publication status badges. |
| `/admin/reusable-blocks` | `/admin/reusable-blocks` | `5` | `false` | — | All 5 seeded blocks rendered cleanly. |
| `/admin/services` | `/admin/services` | `9` | `false` | — | Canonical 9 agency services rendered cleanly. |
| `/admin/industries` | `/admin/industries` | `6` | `false` | — | Canonical 6 industries rendered cleanly. |
| `/admin/portfolio` | `/admin/portfolio` | `20` (paginated of `24`) | `false` | `false` | Category filter pills (`Digital Marketing (4)` .. `Performance Marketing (3)`), `DEMO (non-public)` indicator, confidentiality & status badges crisp. |
| `/admin/film-campaigns` | `/admin/film-campaigns` | `12` | `false` | `false` | Operational vs public presentation badges & `3 stages • 7/8 activities • 2 metrics` summaries aligned cleanly. |
| `/admin/clients` | `/admin/clients` | `18` | `false` | — | Clean client index rendering. |
| `/admin/partners` | `/admin/partners` | `0` (card grid) | `false` | — | Card layout renders without horizontal overflow. |
| `/admin/testimonials` | `/admin/testimonials` | `18` | `false` | — | All 18 demo testimonials rendered cleanly. |
| `/admin/faqs` | `/admin/faqs` | `20` (paginated of `45`) | `false` | — | Paginated FAQ table renders cleanly. |
| `/admin/enquiries` | `/admin/enquiries` | `20` (paginated of `121`) | `false` | `false` | Reference, status/priority pills, assignee, and note/follow-up/proposal counts aligned with zero overflow. |
| `/admin/pipeline` | `/admin/pipeline` | Kanban (`New 26`, `Contacted 20`, `Qualified 20`, `Proposal Sent`) | `false` | `false` | Horizontal Kanban container scrolls cleanly within its column region without document-level overflow. |
| `/admin/follow-ups` | `/admin/follow-ups` | `20` | `false` | — | Overdue and scheduled follow-ups render cleanly. |
| `/admin/seo` | `/admin/seo` | Overview cards + findings | `false` | `false` | Search indexing safeguard (`Non-production safeguard active`), `1/47` eligible inventory, `1` XML sitemap URL, `12` redirects, and `SeoAuditService` safety alerts for indexable flags on demo records clearly surfaced. |
| `/admin/seo/redirects` | `/admin/seo/redirects` | `15` | `false` | — | Seeded `/demo-legacy-campaign-*` redirect rules displayed cleanly. |
| `/admin/settings/company` | `/admin/settings/company` | Grouped settings form | `false` | — | Settings form renders cleanly without overflow. |
| `/admin/audit-logs` | `/admin/audit-logs` | `5` (paginated) | `false` | — | Security and login audit events logged and displayed. |
