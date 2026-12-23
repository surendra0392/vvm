# Route conventions

`routes/web.php` loads the `public.*` names and the `/admin` prefix with `admin.*` names. Use lowercase, hyphenated URLs and stable lowercase slugs.

| URL | Name | Status |
| --- | --- | --- |
| `/` | `public.home` | Live CMS-driven Homepage (Phase 09K; renders safe fallback while unpublished draft) |
| `/about` | `public.about` | Live CMS-driven About Us page (Phase 09L; renders safe fallback while unpublished draft) |
| `/services` | `public.services.index` | Live CMS-driven Services overview page (Phase 09L; renders safe fallback while unpublished draft) |
| `/services/{slug}` | `public.services.show` | Live Service detail route for 8 ordinary published services (Phase 09L; returns permanent HTTP `301 -> /film-promotions` for `film-entertainment-promotions`, HTTP `404` for unknown/draft/archived) |
| `/industries` | `public.industries.index` | Live CMS-driven Industries overview page (Phase 09L; renders safe fallback while unpublished draft) |
| `/industries/{slug}` | `public.industries.show` | Live Industry detail route for 6 published industries (Phase 09L; HTTP 404 for unknown/draft/archived slugs) |
| `/portfolio` | `public.portfolio.index` | Live Our Work exhibition & multi-filter archive (Phase 09M) |
| `/portfolio/{slug}` | `public.portfolio.show` | Live portfolio project detail & canonical case study experience (Phase 09M) |
| `/film-promotions` | `public.film-promotions` | Live dedicated Film & Entertainment Promotions page (Phase 09N; renders safe fallback while unpublished draft) |
| `/contact` | `public.contact.show` | Live Contact & Dynamic Enquiry Page (Phase 09O; renders published sections or honest draft fallback, supports `?type=`, `?service=`, `?industry=`, `?project=`, `?campaign=`, `utm_*`) |
| `/contact/thank-you` | `public.contact.thank-you` | Session-authorized enquiry confirmation receipt (`X-Robots-Tag: noindex, nofollow`, `Cache-Control: no-store, private`, excluded from SSR; guests without receipt redirect `302` to `/contact`) |
| `/enquiries` (`POST`) | `public.enquiries.store` | Public enquiry submission endpoint (CSRF, `throttle:public-enquiry`, honeypot, HMAC submission/idempotency tokens, transactional CRM persistence & durable notification outbox) |
| `/privacy-policy` | `public.privacy-policy` | Live CMS-backed Legal route (Phase 09P; returns `404` while `draft`, renders published revision only) |
| `/terms-and-conditions` | `public.terms-and-conditions` | Live CMS-backed Legal route (Phase 09P; returns `404` while `draft`, renders published revision only) |
| `/pages/{slug}` | `public.pages.show` | Live published custom CMS page route (Phase 09P; `404` while `draft`) |
| `/sitemap.xml` | `public.sitemap` | Dynamic XML sitemap of published, indexable, non-confidential canonical URLs (`X-Robots-Tag: noindex, nofollow`) |
| `/robots.txt` | `public.robots` | Dynamic environment- and release-gate-aware robots policy (`Disallow: /` until `production` + `seo.allow_indexing = true`) |

Additional admin Phase 09O & 09P routes:
- `GET/PATCH /admin/seo*` (`admin.seo.*` — Overview, Inventory, Metadata Editor, Defaults, Structured Data, Sitemap/Robots + Indexing Gate, Redirects CRUD, Issues).
- `GET/PATCH/POST /admin/settings/*` (`admin.settings.*` — Company, Branding, Footer, Social, Multi-menu Navigation Draft/Publish/Discard, Email/Test Mail, Enquiries, Analytics, Privacy).
- `POST /admin/enquiries/{enquiry}/notifications/{notification}/retry` (`admin.enquiries.notifications.retry`) — retries failed or pending customer/admin enquiry notification deliveries.
- `GET /admin/pages/{page}/preview` (`admin.pages.preview`) renders draft-aware previews for `home`, `about`, `services`, `industries`, `portfolio`, `film-promotions`, `contact`, legal pages (`privacy-policy`, `terms-and-conditions`), and custom CMS pages.
| `/dev/design-system` | `public.dev.design-system` | Local/testing showcase only (`404` in production, `noindex, nofollow`) |
| `/admin/login` | `admin.login` | Guest administrator login |
| `/admin/dashboard` | `admin.dashboard` | Protected by database-backed permission |
| `/admin/pages/{page}/preview` | `admin.pages.preview` | Private admin working-draft preview for CMS pages (`home`, `about`, `services`, `industries`; `noindex, nofollow`) |
| `/admin/services/{service}/preview` | `admin.services.preview` | Private admin working-draft preview for Service entities (Phase 09L; `noindex, nofollow`) |
| `/admin/industries/{industry}/preview` | `admin.industries.preview` | Private admin working-draft preview for Industry entities (Phase 09L; `noindex, nofollow`) |
| `/admin/portfolio/{project}/preview` | `admin.portfolio.preview` | Private admin working-draft preview for Portfolio project & case-study entities (Phase 09M; `noindex, nofollow`) |
| `/admin/film-campaigns/{campaign}/preview` | `admin.film-campaigns.preview` | Private admin working-draft preview for Film Campaign entities (Phase 09N; `noindex, nofollow`) |
| `/up` | Framework health check | Operational |

Reserved paths return 404. `PublicSiteDataService` computes `available` flags dynamically from `Route::has(...)` so `PublicHeader` and `PublicFooter` omit unbuilt Phase 09K–09O links instead of emitting broken 404 navigation targets. Keep Film Promotions canonical at `/film-promotions`. Link the related service there and use a permanent redirect if an older equivalent URL must be supported. Public detail routes should resolve published records only. Legal routes require approved text before publication.

The Fortify public login, registration, reset, verification, confirmation and 2FA routes are disabled. Starter dashboard and settings routes were removed. Undefined admin paths return 404. Every admin response carries `X-Robots-Tag: noindex, nofollow` and private no-store. See [all registered administrator routes](AUTHENTICATION_ROUTE_REFERENCE.md).
