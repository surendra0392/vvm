# Visual Vibe Media — Database Integrity Report (Phase 09E.1)

**Audit Date:** December 2026  
**Active Development Instance:** Isolated MySQL `8.4.13 LTS` (`127.0.0.1:33384`, schema `visual_vibe_media`) — host MySQL 8.0 (`:3306`) untouched.  
**Disposable Verification Instance:** Isolated MySQL `8.4.13 LTS` (`127.0.0.1:33409`, schema `visual_vibe_media_phase09b_test`) — provisioned for destructive rollback/replay & constraint tests, then removed cleanly.

## 1. Schema & Migration Summary
- **Starting Table Count (Post-09B/09C/09E):** 59 tables (14 migrations; 58 at Phase 09B + `admin_sessions` in Phase 09C; plus Laravel `migrations` metadata table = 60 total in `SHOW TABLES`, now **65** tables total after 5 new Phase 09E.1 tables).
- **Incremental Phase 09E.1 Migrations Added (4 migrations, total 18 applied):**
  1. `2026_12_15_000001_add_editorial_workflow_and_locking_columns` — adds `lock_version`, `has_unpublished_changes`, `published_revision_id`, and `published_by_admin_id` across the 9 publishable content tables plus `lock_version` on `page_sections` and `page_section_items`.
  2. `2026_12_15_000002_create_editorial_workflow_tables` — creates `content_reviews` and `publication_schedules` (with unique `active_lock_key` preventing concurrent duplicate active schedules and MySQL CHECK constraints).
  3. `2026_12_15_000003_create_crm_proposals_conversions_notifications_and_media_folders` — creates `media_folders`, `admin_notifications`, `enquiry_proposals`, `enquiry_conversions` (unique `enquiry_id`), and adds `media_folder_id`, `conversion_status`, `conversion_error`, `is_canonical`, `canonical_slot`, `is_alternative_candidate` to `media_assets`.
  4. `2026_12_15_000004_expand_audit_events_for_phase09e1` — expands `activity_logs` MySQL CHECK constraint `activity_logs_check_11` to include all Phase 09E.1 editorial, scheduling, revision, governance, media, and CRM audit events.
- **No Destructive Commands Run on Active Dev DB:** Zero `migrate:fresh`, `db:wipe`, or rollbacks were executed against `visual_vibe_media` on `:33384`.

## 2. Rollback, Replay & Real MySQL 8.4 Constraint Verification
Executed against disposable MySQL 8.4.13 schema `visual_vibe_media_phase09b_test` on `127.0.0.1:33409`:
- Full migration (`18/18` migrations): **PASSED**.
- Incremental 4-step rollback (`php artisan migrate:rollback --step=4 --force`): **PASSED** (during testing, uncovered and fixed custom FK drop names in `000001` and `000003` so all 4 migrations roll back cleanly in MySQL 8.4!).
- Replay (`php artisan migrate --force`): **PASSED**.
- Repeated foundational seeding (`php artisan db:seed --force` twice): **PASSED** with zero duplicate records and zero overwritten edits.
- Real MySQL 8.4 Pest integration suites (`MysqlDatabaseIntegrityTest` + `Phase09e1MysqlIntegrityTest`): **4/4 PASSED (0 skipped)** verifying:
  - Controlled status CHECK constraints, budget ordering (`budget_min <= budget_max`), single section owner, no self-related services, soft-delete singleton uniqueness, cross-owner rejection, and referenced media deletion protection.
  - Unique `publication_schedules.active_lock_key` constraint.
  - Unique `enquiry_conversions.enquiry_id` constraint.
  - Expanded `activity_logs` audit event CHECK constraint accepting Phase 09E.1 events and rejecting uncontrolled values.

## 3. Master Data & Relational Integrity Audit (Active Dev MySQL 8.4)
| Check | Observed Value | Expected / Policy | Status |
| --- | --- | --- | --- |
| Total tables (`SHOW TABLES`) | `65` | 60 baseline + 5 new Phase 09E.1 | Verified |
| Applied migrations | `18` | 14 baseline + 4 incremental | Verified |
| Services count | `9` (incl. exact `N-HOUSE PR & PUBLIC RELATIONS`) | 9 approved, 0 duplicates | Verified |
| Film Promotions service destination | `dedicated_page` -> `/film-promotions` | Canonical dedicated page | Verified |
| Industries count | `6` | 6 approved, 0 duplicates | Verified |
| Core & legal pages count | `9` | 7 core + 2 legal, 0 duplicates | Verified |
| System roles count | `8` | 8 approved roles | Verified |
| Granular permissions count | `102` | 91 baseline + 11 Phase 09E.1 | Verified |
| Media folders count | `13` | 10 website groups + 3 operational | Verified |
| Registered & active media assets | `64` active (`64` physical originals, `64` WebP derivative sets) | 64 source PNGs imported privately | Verified |
| Orphan `page_sections` (no owner) | `0` | 0 | Verified |
| Duplicate slugs (`services`, `industries`, `pages`) | `0` / `0` / `0` | 0 | Verified |
| Seeded demo portfolio / testimonials / admins | `0` / `0` / `0` | No fabricated public business data or insecure default admins | Verified |
