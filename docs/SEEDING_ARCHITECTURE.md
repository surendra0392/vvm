# Three-Layer Seeding Architecture

Phase 09R enforces strict separation between safe foundational seeding, isolated development/QA demonstration data, and deterministic automated test fixtures.

## 1. Layer Breakdown & Safety Boundaries

| Layer | Entry Point | Purpose | Environment Guard |
| --- | --- | --- | --- |
| **Layer 1: Foundation** | [`DatabaseSeeder`](../database/seeders/DatabaseSeeder.php) / [`FoundationSeeder`](../database/seeders/Foundation/FoundationSeeder.php) (`php artisan vvm:seed:foundation`) | Idempotent roles (`8`), permissions (`109`), 9 core pages, 9 services, 6 industries, 7 portfolio categories, 35 baseline FAQs, settings defaults, navigation defaults, Phase 09L/09M/09N/09O/09P editorial drafts, and media catalog sync when physical assets exist (`64` assets). | Safe in all environments; never creates production Super Admin passwords, fake projects, fake metrics, fake campaigns, testimonials, or enquiries. |
| **Layer 2: Development Demo** | [`DevelopmentDemoSeeder`](../database/seeders/Development/DevelopmentDemoSeeder.php) (`php artisan vvm:seed:demo`) | Populates realistic agency demonstration volumes for UI/workflow testing in isolated environments: 12 demo admins (`@vvm-demo.example.test`), 5 reusable blocks + workflow reviews/schedule, 18 clients, 8 partners, 24 `is_demo=true` portfolio projects (16 case studies, 60 metrics), 12 `is_demo=true` film campaigns (36 stages, 90 activities, 24 metrics), 18 testimonials, 10 extra draft FAQs (`45` total), 120 `DEMO-2026-*` enquiries (30 film details, 240 notes, 90 follow-ups, proposals, communications, conversions), and 15 `/demo-legacy-campaign-*` redirects. | Enforced by [`DemoSeedingGuard`](../app/Services/Database/DemoSeedingGuard.php): aborts in `production`, when `config('site.allow_demo_seed')` (`VVM_ALLOW_DEMO_SEED`) is false, or when the target database looks like `prod`/`live`. Forces `mail.default = 'array'` and `queue.default = 'sync'`. |
| **Layer 3: Test Fixtures** | Model factories (`48` factories in [`database/factories/`](../database/factories/)) + [`VvmTestScenarios`](../tests/Support/Scenarios/VvmTestScenarios.php) | Fast, isolated, deterministic entity graphs (`draftPageWithApprovedReview`, `publishedServiceWithMedia`, `confidentialPortfolioProject`, `publishedFilmCampaignLifecycle`, `enquiryConvertedToClient`) for Pest suites. | Test suite only (`RefreshDatabase` on dedicated test DB). |

## 2. Artisan Commands

| Command | Purpose |
| --- | --- |
| `php artisan vvm:seed:foundation` | Runs Layer 1 [`FoundationSeeder`](../database/seeders/Foundation/FoundationSeeder.php) deterministically without touching existing editorial content. |
| `php artisan vvm:seed:demo` | Verifies [`DemoSeedingGuard`](../app/Services/Database/DemoSeedingGuard.php), runs Layer 1 (`FoundationSeeder`) followed by Layer 2 (`DevelopmentDemoSeeder`), and preserves public `is_demo = false` isolation. |
| `php artisan vvm:seed:verify` | Prints live counts across Foundation and Demo layers so QA operators can inspect dataset completeness before testing. |
| `php artisan vvm:demo:purge [--dry-run] [--force-purge]` | Audits or safely removes all synthetic `@vvm-demo.example.test`, `DEMO-2026-*`, `demo-*`, and `is_demo = true` records in FK-safe dependency order without touching Layer 1 baseline records (`--dry-run` is read-only). |

## 3. Layer 2 Demo Seeders (`database/seeders/Development/`)

1. [`DemoAdministratorsSeeder`](../database/seeders/Development/DemoAdministratorsSeeder.php) — 12 demo admins across all 8 roles with per-execution high-entropy passwords and confirmed TOTP via `forceFill()` for `super-admin` / `administrator` accounts.
2. [`DemoCmsWorkflowSeeder`](../database/seeders/Development/DemoCmsWorkflowSeeder.php) — 5 reusable blocks, initial revision snapshots via `ContentGraphService::captureSnapshot()`, editorial reviews (`pending`/`approved`/`rejected`), and a future publication schedule.
3. [`DemoClientsAndPartnersSeeder`](../database/seeders/Development/DemoClientsAndPartnersSeeder.php) — 18 synthetic clients (`Demo Client — ...`) and 8 synthetic production/channel partners.
4. [`DemoPortfolioSeeder`](../database/seeders/Development/DemoPortfolioSeeder.php) — 24 `is_demo = true` portfolio projects, 16 case studies, and 60 metrics across all 7 categories, mixed confidentialities (`public`, `client_anonymized`, `private`), and public-isolated published-shaped rows.
5. [`DemoFilmCampaignsSeeder`](../database/seeders/Development/DemoFilmCampaignsSeeder.php) — 12 `is_demo = true` film campaigns spanning pre-release, theatrical release, and post-release stages (36 stages, 90 activities, 24 metrics).
6. [`DemoTestimonialsAndFaqsSeeder`](../database/seeders/Development/DemoTestimonialsAndFaqsSeeder.php) — 18 demo testimonials plus 10 additional draft FAQs (`45` total FAQs when active alongside 35 baseline FAQs).
7. [`DemoCrmSeeder`](../database/seeders/Development/DemoCrmSeeder.php) — 120 `DEMO-2026-*` enquiries spanning all `EnquiryType`, `LeadStatus`, and `Priority` states, 30 `FilmEnquiryDetail` rows, 240 internal notes, 90 follow-ups (including overdue SLA items), status/assignment histories, proposals, communications, notifications, and won client conversions.
8. [`DemoRedirectsSeeder`](../database/seeders/Development/DemoRedirectsSeeder.php) — 15 `/demo-legacy-campaign-*` redirect rules for SEO redirect-manager testing.
9. [`DevelopmentDemoSeeder`](../database/seeders/Development/DevelopmentDemoSeeder.php) — Top-level deterministic orchestrator (`0` demo records leak into public scopes).
