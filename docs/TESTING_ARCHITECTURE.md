# Automated Testing & Verification Architecture (Phase 09R)

Visual Vibe Media uses a multi-tier testing pyramid across isolated Layer 3 Pest fixtures, Vitest React/SSR suites, live MySQL 8.4 rebuild/queue checks, and real headless browser QA.

## 1. Layer 3 Factories & Deterministic Scenario Builders

- **Model Factories (`48` files in [`database/factories/`](../database/factories/)):** Cover all domain models requiring fixture generation, including Phase 09R additions for `AdminNotification`, `AdminSession`, `ContentReview`, `EnquiryConversion`, `EnquiryNotification`, `EnquiryProposal`, `MediaFolder`, and `PublicationSchedule`.
- **Scenario Helpers ([`tests/Support/Scenarios/VvmTestScenarios.php`](../tests/Support/Scenarios/VvmTestScenarios.php)):** Reusable scenario builders (`adminForRole`, `publishedService`, `publishedIndustry`, `publishedPage`, `publishedPortfolioWithCaseStudy`, `publishedFilmCampaignLifecycle`, `submittedEnquiry`, `verifiedPublicMedia`, `activatePublicMediaForTests`).

## 2. Automated Verification Suites (Verified Post-Final-Edit)

| Suite / Check | Scope & Command | Observed Result |
| --- | --- | --- |
| **Full Pest Backend Suite** | `php artisan test --compact` (`27` files covering Unit, Auth/2FA/RBAC, DB Integrity, Editorial Reviews, Scheduled Publishing, Catalog, Portfolio, Film Promotions, Enquiries/CRM, SEO/Settings/Consent, Motion/Perf & Phase 09R Seeding/Integration) | **`187 passed (2956 assertions)`**, **`4 skipped`** (`MysqlDatabaseIntegrityTest` / `Phase09e1MysqlIntegrityTest` skip when `VVM_PHASE09B_TEST_MYSQL_PASSWORD` for legacy port `33409` is unset; verified independently on live MySQL `8.4.13` `visual_vibe_media_test`) |
| **Phase 09R Dedicated Suites** | `Phase09rSeedingAndIntegrityTest` (`4`), `Phase09rPermissionAndSecurityMatrixTest` (`2`), `Phase09rWorkflowAndIntegrationTest` (`5`) | **`11 passed (167 assertions)`** covering 8-role RBAC (`403`/redirects), `vvm:seed:foundation`, `DemoSeedingGuard`, `vvm:seed:demo`, `vvm:demo:purge`, editorial->schedule->diff->rollback, confidentiality sitemap eviction, enquiry idempotency & transaction rollback, CRM progression->overdue reminder, and redirect cycle rejection |
| **Frontend Component & Accessibility Suite** | `npm test` (Vitest v5.1.2, `8` files in `resources/js/tests/`) | **`8 files, 41 tests passed`** (Public Design System, Homepage, Catalog, Portfolio, Film Promotions, Contact Enquiry, SEO/Consent/Analytics, Motion & Accessibility) |
| **Static Analysis & Code Style** | `php -d memory_limit=1G vendor/bin/phpstan analyse` (`355` files), `php vendor/bin/pint --test`, `npm run types:check`, `npm run lint`, `npm run format:check` | **`0` errors**, **`0` warnings** across PHP and TypeScript |
| **Production Client + SSR Build** | `npm run build:ssr` (`vite build && vite build --ssr`) | Passed (`bootstrap/ssr/app.js` `88.15 KB` / `20.96 KB` gzip; `app.css` `118.64 KB` / `18.29 KB` gzip) |

## 3. MySQL 8.4, Queue Worker & Code Coverage Notes

- **Fresh MySQL 8.4 Rebuild & Idempotency:** Verified on disposable `visual_vibe_media_test` (20 migrations forward, double `vvm:seed:foundation`, double `vvm:seed:demo`, `--dry-run` + `--force-purge`, `vvm:integrity:check --strict-media`), then dropped cleanly.
- **Database Queue Execution:** Verified `QUEUE_CONNECTION=database` in disposable `visual_vibe_media_demo` (`3` jobs enqueued for `VVM-20261216-NIEZIK` -> `php artisan queue:work database --stop-when-empty --tries=1` processed `SendEnquiryCustomerAcknowledgementJob` + `2` `SendEnquiryAdminNotificationJob`s -> `0` remaining, `0` failed, `3` logged notifications).
- **Live Browser QA:** Headless Chrome `158.0.8127.109` verified 2FA admin sign-in and 20 populated Admin screens (`0` overflow desktop/mobile, `0` console errors/exceptions/HTTP failures) + `/portfolio` demo isolation. See [Phase 09R Browser Test Report](PHASE_09R_BROWSER_TEST_REPORT.md).
- **PHP Line/Branch Coverage Percentage:** Local PHP `8.4.28` CLI on this host does not load `xdebug` or `pcov` (`php -m` confirmed neither extension is present), so automated line/branch coverage `%` instrumentation was not run; functional verification rests on the `187`-test Pest suite, `41`-test Vitest suite, MySQL integrity harness, queue worker run, and live Chrome QA.
