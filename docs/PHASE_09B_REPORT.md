# Phase 09B implementation report

Verification date 11 December 2026.

## Executive summary

The existing Visual Vibe Media application now has a normalized MySQL database foundation covering administrator IAM, content and publication, catalogue, portfolio and film, media, enquiries, site configuration and auditing. The admin guard and authentication flows remain Phase 09C work.

## Workspace and isolation audit

The existing Laravel 13 application was preserved. The pre-change schema had seven tables and three applied foundation migrations. It had no admin tables, users table, business data or package-owned media table. The framework User model remains for the session guard. The public route list contained only the home and health endpoint.

Laravel's active connection was checked against schema `visual_vibe_media`, MySQL 8.4.13, host `127.0.0.1`, port `33384` and enabled foreign-key checks before migration. The seven framework tables and their migration history were preserved. The existing Windows MySQL 8.0 instance was outside the task. No destructive migration commands ran on the development schema.

Rollback and replay used a second loopback MySQL 8.4 instance on port `33409`, a dedicated schema `visual_vibe_media_phase09b_test` and an account whose grants were limited to that schema. Standard tests were forced to in-memory SQLite through `phpunit.xml`. The additional MySQL tests independently verified endpoint, database name, version and enabled foreign keys before opening a transaction.

## Migrations and schema

| Migration | Tables added |
| --- | ---: |
| `2026_12_11_000001_create_admin_identity` | 6 |
| `2026_12_11_000002_create_content_catalog` | 7 |
| `2026_12_11_000003_create_portfolio_and_campaigns` | 12 |
| `2026_12_11_000004_create_cms_content` | 10 |
| `2026_12_11_000005_create_media_registry` | 2 |
| `2026_12_11_000006_create_enquiry_management` | 7 |
| `2026_12_11_000007_create_navigation_seo_settings` | 6 |
| `2026_12_11_000008_create_media_table` | 1 |
| **New** | **51** |
| **Total after Phase 09B** | **58** |

Direct inspection found **658 columns, 79 foreign keys and 64 check constraints**. It verified all tables use InnoDB and utf8mb4_0900_ai_ci. No orphans were found in the inspected SQL foreign keys or populated polymorphic associations. See [table inventory and ownership](DATABASE_ARCHITECTURE.md), [schema and deletion rules](DATABASE_SCHEMA.md), [indexes and primary keys](DATABASE_INDEXES.md) and [ER diagrams](ENTITY_RELATIONSHIPS.md).

Forty Eloquent models and matching factories were created in `app/Models/` and `database/factories/`. Their names, backed enum values and sensitive attributes are documented in the [data dictionary](DATA_DICTIONARY.md). Shared Eloquent and data validation support is in `app/Models/Concerns/` and `app/Support/`. All 40 default factories persisted in isolated test cases. Portfolio and film campaign factories default to demo data.

## Domain results

- **IAM:** Distinct administrator identity, hashed passwords, encrypted 2FA values, eight configurable roles, unique role grants and a separate reset-token storage structure. Viewer has view-only grants. The existing Fortify route registration stays disabled. [RBAC](ADMIN_RBAC_ARCHITECTURE.md)
- **CMS and publication:** Seven singleton page types, legal drafts, shared owner-checked sections, repeatable items, ordered reusable blocks and sanitized per-entity revision history support. A published scope checks the due timestamp and domain eligibility. [Content](CONTENT_MODEL.md) · [Publication](PUBLICATION_WORKFLOW.md)
- **Services and industries:** Nine approved service names and six industry names, including the exact N-HOUSE PR & PUBLIC RELATIONS name. Film & Entertainment Promotions links to the dedicated `/film-promotions` path. Related services and industry/service relationships use normalized pivots. [Project overview](PROJECT_OVERVIEW.md)
- **Portfolio and film:** Projects, one-to-one case studies, categories and curated connections, independent campaign operations and publication, stage/activity ownership checks and verifiable public metrics. Private, draft and demo records are excluded by publication scopes. [Publication](PUBLICATION_WORKFLOW.md)
- **Media:** Spatie's package-owned file schema, reusable registry with explicit relationships and singleton placement keys. Actual source counts were verified and metadata registered. Sixty-four external PNGs are pending physical import, including eight additional candidates; the package has zero file records. [Asset inventory](ASSET_INVENTORY.md) · [Media](MEDIA_ARCHITECTURE.md)
- **Enquiries:** A single primary service, optional industry and assignee, one-to-one film detail, decimal budget checks, internal records, due dates and preserved histories. [Enquiries](ENQUIRY_ARCHITECTURE.md)
- **Navigation, SEO and settings:** Four menus, same-menu nesting, safe validated URL destinations, redirect loop checks, one metadata record per eligible subject and typed settings with a public allowlist. Audit payloads are allowlisted and normal model updates or deletes are rejected. [Relationships](ENTITY_RELATIONSHIPS.md) · [Retention](DATA_RETENTION.md)

## Seed results

Repeated seeding on the intended development schema produced identical row snapshots across all seeded tables. The application tests additionally changed a service, removed a viewer grant and edited a menu label, then verified all three edits survived a rerun. Stable keys remained unique.

| Data | Rows |
| --- | ---: |
| Roles, permission keys, role/permission mappings | 8, 83, 240 |
| Pages, services, industries | 9, 9, 6 |
| Portfolio categories, FAQ categories | 7, 5 |
| Menus, menu items | 4, 22 |
| Typed settings | 39 |
| Pending media assets | 64 |
| Admin accounts and Spatie file records | 0 each |

See [seeding guidelines](SEEDING_GUIDELINES.md) for ownership and rerun behavior.

## Verification

| Check | Result |
| --- | --- |
| `php artisan about`, `php artisan migrate:status`, `php artisan route:list` | Laravel boots. All 11 migrations are applied. The route list still has only home and health. |
| Disposable MySQL schema rollback/replay | All 11 migrations rolled back to the empty migration repository, then replayed and seeded with foreign keys enabled. |
| `php artisan test` with disposable MySQL enabled | **82 passed, 358 assertions**. Includes 20 Phase 09A tests and three MySQL-only integrity tests. |
| `vendor/bin/pint.bat --test`, `composer types:check` | Passed. |
| `npm run types:check`, `npm run lint`, `npm run format:check` | Passed. |
| `npm run build`, `npm run build:ssr`, `php artisan inertia:check-ssr` | Passed. The local HTTP home included the server-rendered headline. The admin dashboard returned 404 with noindex. |
| `composer audit`, `npm audit` | Zero advisories reported by both tools. |
| Direct MySQL inspection and seed replay | Tables, columns, indexes, checks, foreign keys, orphan queries, master keys and seed row snapshots were verified. |

## Files and implementation choices

- Eight incremental migration files, 40 model classes, 40 factories, backed enums, seeder classes and model/support utilities were added or updated. The installed Spatie media migration was published with a rollback method.
- Tests were added under `tests/Feature/` for content, operations, factory generation and MySQL integrity. The original Phase 09A tests were preserved.
- Composer added Faker as a development-only dependency. Larastan now parses the existing method-style Laravel casts. No production package or framework upgrade was needed.
- Project conventions, README, architecture, roadmap, asset inventory, technology stack and environment setup were updated. The database documents cover the actual deployed development schema and the corresponding model contracts.
- Sections share one table across four direct owners, avoiding duplicate authoring patterns. A single primary enquiry service is authoritative. Media uses categories and ordered assignments. Film campaign metrics have a separate table and verification rules.
- The MySQL tests use a dedicated opt-in server. To rerun them, provision an isolated instance on port 33409 with only the schema/account described above, migrate and seed it using explicit test connection overrides, and provide its password via `VVM_PHASE09B_TEST_MYSQL_PASSWORD`. Regular tests never adopt that connection by default.

## Readiness and outstanding work

Phase 09B is ready for Phase 09C. The admin authentication, password reset, two-factor flow and authorization enforcement are still to be implemented. Existing encrypted casts require coordination with Fortify's own encryption in that phase. Publication and editing interfaces, physical asset import and conversions, lead workflows, retention execution and a production deployment remain future work. The original external images, approved logo, favicon and fonts are not served by this phase.
