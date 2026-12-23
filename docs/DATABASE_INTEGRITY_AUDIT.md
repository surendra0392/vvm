# Database Integrity Audit (Phase 09R)

Audited against MySQL `8.4.13` (`visual_vibe_media` live baseline + fresh disposable `visual_vibe_media_test` MySQL rebuilds).

## 1. Schema & Architectural Inventory

| Inventory Metric | Verified Count / Status | Verification Method |
| --- | --- | --- |
| Database Tables | **67** tables (InnoDB, `utf8mb4`) | `SHOW TABLES` on `visual_vibe_media` |
| Foreign Key Constraints | **123** referential constraints (`information_schema.REFERENTIAL_CONSTRAINTS`) | Live MySQL catalog query |
| Unique Constraints | **43** (`information_schema.TABLE_CONSTRAINTS`) | Live MySQL catalog query |
| Migrations | **20 / 20** `[Ran]` (`0` pending) | `php artisan migrate:status` |
| Eloquent Models | **49** models in `app/Models/` (48 domain + `User`) | Direct filesystem count + `HasFactory` coverage |
| Application Enums | **38** backed enums in `app/Enums/` | Direct filesystem count |
| Model Factories | **48** factories in `database/factories/` | Direct filesystem count |
| Registered Routes | **237** (`19 public.*`, `217 admin.*`, `1 /up`) | Laravel router inspection |
| RBAC Roles & Permissions | **8** roles, **109** permissions (`viewer` has `[]` non-view permissions) | `FoundationSeeder` + `Phase09rPermissionAndSecurityMatrixTest` |

## 2. Automated Read-Only Integrity Audit (`php artisan vvm:integrity:check`)

Implemented by [`DatabaseIntegrityService`](../app/Services/Database/DatabaseIntegrityService.php) and [`VerifyDatabaseIntegrity`](../app/Console/Commands/VerifyDatabaseIntegrity.php):

- **Foundation completeness**: Confirms all 8 RBAC roles, core CMS pages (`9`), canonical services (`9`), industries (`6`), and grouped settings (`group` + `key`).
- **Orphan & composite ownership checks**: Validates foreign links across `page_sections`, `content_revisions`, `project_service`, `project_industry`, and enforces the MySQL composite FK (`film_campaign_id`, `film_campaign_stage_id`) on `film_campaign_activities`.
- **CRM consistency**: Verifies every `film_enquiry_details` record maps cleanly to an existing `Enquiry` with `enquiry_type = film_promotion`.
- **Slug, uniqueness & redirect loop checks**: Flags duplicate slugs/references and self-redirect loops (`source_path === destination`).
- **Published revision & private media boundary**: Confirms `published_revision_id` points cleanly to matching owning entities and zero private-visibility `MediaAsset` files are mirrored onto `public_delivery` (`--strict-media` also runs [`VerifyMediaStorage`](../app/Console/Commands/VerifyMediaStorage.php) confirming all `64/64` originals and WebP conversion sets).

**Live Baseline Output (`visual_vibe_media`):** Exit `0` — `0` critical issues, `0` warnings (`64` media assets verified, `0` private leaks, `0` missing originals, `0` demo rows).

## 3. Clean Rebuild, Idempotency & Rollback Findings

Verified in an isolated disposable MySQL database (`visual_vibe_media_test`, dropped post-audit):
- All 20 migrations execute cleanly forward from empty schema.
- Running [`FoundationSeeder`](../database/seeders/Foundation/FoundationSeeder.php) twice preserves exact baseline counts (`8` roles, `109` permissions, `9` core pages, `9` services, `6` industries, `7` portfolio categories, `35` FAQs, `64` media assets, `77` settings) and preserves administrator editorial modifications.
- Running `vvm:seed:demo` twice produces exact deterministic demo counts (`24` projects, `16` case studies, `60` metrics, `12` campaigns, `36` stages, `90` activities, `24` campaign metrics, `18` clients, `8` partners, `18` testimonials, `45` total FAQs, `120` enquiries, `30` film details, `240` notes, `90` follow-ups, `15` redirects, `5` blocks).
- `vvm:demo:purge --force-purge` cascades child tables safely against MySQL `ON DELETE RESTRICT` constraints and restores `100%` of Layer 1 records (`vvm:integrity:check` exits `0`).
- **Recorded Rollback Limitation:** Rolling back `2026_12_16_000002_add_phase09p_seo_settings_and_legal_support.php` fails with a MySQL `settings_check_9` constraint violation whenever `privacy` group settings created by `Phase09pSettingsAndLegalSeeder` still exist in `settings`. Production rollbacks should rely on pre-deployment logical database backups or purge `privacy`/`system` setting rows prior to down-migration.
