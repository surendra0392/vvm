# Phase 09E.1 — Authoritative Implementation Plan

This plan executes Phase 09E.1 in the mandatory 6-checkpoint sequential order, verifying tests, static analysis, and builds between checkpoints while strictly preserving existing data, migrations, and valid tests.

---

## Checkpoint 09E.1A — Complete Workspace Audit & Gap Analysis (COMPLETE)
- Audited all documentation, 59 MySQL 8.4 tables, 14 migrations, 42 models, 33 enums, 87 routes, 50 controllers, 3 commands, 77 frontend files, 64 external source PNGs, and all quality checks.
- Authored evidence-based `docs/PHASE_09E1_GAP_ANALYSIS.md` and `docs/PHASE_09E1_IMPLEMENTATION_PLAN.md`.
- Fixed baseline `eslint.config.mjs` ignore patterns and `routes/console.php` lint hygiene.

## Checkpoint 09E.1B — Editorial Workflow, Publication Architecture & Scheduling
1. **Incremental Migrations (non-destructive, MySQL 8.4 + SQLite compatible):**
   - `2026_12_15_000001_add_editorial_workflow_and_locking_columns.php`: `lock_version`, `published_revision_id`, `published_by_admin_id`, `has_unpublished_changes` across publishable content models.
   - `2026_12_15_000002_create_editorial_workflow_tables.php`: `content_reviews` and `publication_schedules` (with `active_lock_key` concurrency uniqueness).
   - `2026_12_15_000003_create_crm_proposals_conversions_notifications_and_media_folders.php`: `admin_notifications`, `enquiry_proposals`, `enquiry_conversions`, `media_folders`, and media tracking columns on `media_assets`.
   - `2026_12_15_000004_expand_audit_events_for_phase09e1.php`: expand `activity_logs` CHECK constraint and `AuditEvent` enum; add `Phase09e1PermissionAdditionsSeeder` (idempotent).
2. **Core Domain Services:**
   - Expand `Audit` service (`Audit::recordModel(...)`) for full cross-module auditability with redacted `AuditPayload`.
   - Expand `RevisionSnapshot` to Schema v2 (full content graph: parent attributes, sections, section items, hero slides, media assignments, CTAs, curated relationships, SEO metadata) while preserving v1 read/filter compatibility.
   - Build `PublicationValidator` (content-type-aware actionable errors, confidentiality/consent/media/CTA/rich-text checks).
   - Build `EditorialReviewService` (submit immutable revision, assign reviewer, approve, request changes, reject, revoke, explicit separation-of-duties policy with documented single-owner Super Admin support).
   - Build `PublicationService` (transactional row-locked publish of exact approved revision, unpublish, archive, restore, post-commit audit + notifications, draft isolation).
   - Build `PublicationScheduleService` & rewrite `PublishScheduledPages` (`content:publish-scheduled` with bounded batch, row locking, full revalidation of approval/permissions/confidentiality/media, retry & failure recording, `withoutOverlapping()` in `routes/console.php`).
   - Build `AdminNotificationService` (per-recipient, deduplicated, safe internal links).
3. **Verification:** Run incremental migrations on MySQL 8.4 + `php artisan test` + `php artisan schedule:list`.

## Checkpoint 09E.1C — Rich Text Editor, Revision Comparison, Restoration & Concurrency
1. **Rich Text Architecture:**
   - Verify & install React 19-compatible TipTap packages (`@tiptap/react`, `@tiptap/pm`, `@tiptap/starter-kit`, `@tiptap/extension-underline`, `@tiptap/extension-link`, `@tiptap/extension-image`).
   - Build server-side `RichTextSanitizer` (DOMDocument allowlist, XSS/event/iframe/SVG/URL/depth/size protection, MediaAsset ownership validation, plain-text-to-HTML migration helper, safe structured AST extractor).
   - Build shared `<RichTextEditor>` (SSR-safe `immediatelyRender: false`, controlled formatting toolbar, link dialog, integrated `<MediaPicker>` image insertion) and `<RichTextRenderer>` (AST-based, zero `dangerouslySetInnerHTML`, brand typography).
2. **Revision Services & Concurrency:**
   - Build `RevisionService` (create snapshot, paginated listing, safe restore into working draft preserving current draft as revision & preserving live published revision, warning on invalid/private historical media).
   - Build `RevisionDiffService` (structured readable diff across attributes, sections added/removed/modified/reordered/toggled, items, hero slides, media assignments with thumbnails, CTAs, relationships, rich text, SEO).
   - Implement optimistic concurrency guard (`OptimisticLocking` helper / `lock_version` validation rejecting stale updates with HTTP 409 / actionable conflict payload).
3. **Verification:** `npm run types:check`, `npm run build:ssr`, `php artisan test`.

## Checkpoint 09E.1D — Complete Cross-Module Integration & Missing Administration Functionality
1. **Unified Admin Shell, Navigation & Reusable UI Library:**
   - Eliminate double-layout defect (`AdminProtectedLayout` becomes the single shell with collapsible sidebar, mobile drawer, header breadcrumbs, notification bell, account menu, `<Head>` titles, and valid brand tokens).
   - Activate complete permission-aware navigation in `resources/js/lib/admin-navigation.ts` covering Workspace, Website Content (incl. Content Reviews & Publication Schedule), Portfolio & Campaigns, Media, Business/CRM, Administration, and My Account.
   - Add reusable shared UI primitives (`AdminPageHeader`, `DataTable` with search/filters/pagination, `StatusBadge`, `Modal`/`Dialog`, `Tabs`, `Select`, `Textarea`, `Checkbox`, `MediaPicker`, `RevisionDiffView`, `EditorialWorkflowBar`, `ConflictBanner`).
2. **Complete Module Controllers, Policies, Form Requests & React Workspaces:**
   - **Governance:** Administrators (full lifecycle via `AdminAccess`, password confirmation, session revocation, final Super Admin protection), Roles & Permissions (CRUD + permission matrix + system role protection), Audit Logs (safe projection + filters).
   - **CMS:** Pages CMS (CRUD, core protection, archive/restore, structured Sections & Items/Hero Slides/CTAs editor, preview), Reusable Blocks (CRUD + revisions/publish), FAQs & Categories (CRUD + rich text + publish), Content Reviews Queue & Reviewer Workspace, Publication Schedule Calendar/Agenda, Unified Revision History / Diff / Restore views.
   - **Services & Industries:** Fix `sort_order` & `faqAssignments`, complete CRUD/edit, sections, capabilities/deliverables/process, industries/related-services/FAQ sync, media assignments, workflow/revisions.
   - **Portfolio & Film Campaigns:** Fix relations & `publication_status`, complete Portfolio Categories, Projects, Case Studies, Project Metrics (verification/revocation), Film Campaigns (3 standard stages, activities, collaborations, press coverage, verified metrics, operational vs public isolation), Clients, Partners, Testimonials (explicit approval/withdrawal + edit-invalidates-approval rule).
   - **CRM & Enquiries:** Explicit authorized projections, Enquiry Inbox (manual create, search/filter, status/priority/assignment with locked history, archive), Enquiry Detail (notes, communications, follow-ups, private attachments via MediaPicker, proposals, idempotent client & draft-campaign conversion), Kanban Pipeline (interactive status transitions), Follow-ups Agenda + `crm:send-follow-up-reminders`, Proposals tracker, Conversions log, CRM Analytics Dashboard, safe CSV export (`enquiries.export`, formula-injection neutralized), Notification Center, and `PublicEnquirySubmissionService`.
3. **Verification:** `vendor/bin/phpstan analyse`, `vendor/bin/pint --test`, `npm run types:check`, `npm run lint`, `npm run build:ssr`, `php artisan test`.

## Checkpoint 09E.1E — Security, Privacy, Data Integrity, Media & Public Resolver Hardening
1. **Media Hardening & Physical Import:**
   - Publish & harden `config/media-library.php`; add Spatie conversions (`thumb`, `card`, `hero` in WebP/JPEG via GD without upscaling); enforce strict MIME/signature upload validation; move/revoke public files immediately when visibility changes to private; add authorized private media streaming route enforcing parent confidentiality (IDOR-proof).
   - Complete `media:import-website-assets` and import all 64 verified PNGs from `E:\Visual Vibe Media\assests images` with SHA-256 verification, derivative generation, unambiguous canonical slot reconciliation, and explicit review register for the 8 alternative candidates.
   - Link `public/storage` (`php artisan storage:link`) and add `media:verify-storage` (local + R2 dry-run check).
2. **Security & Privacy Hardening:**
   - Enforce `HandleInertiaRequests::$withoutSsr` on all protected `admin/*` routes.
   - Add missing model Policies, cross-record parent-child IDOR checks across every nested route, and recent-password confirmation on sensitive governance actions.
   - Enforce live **Publication Privacy Overrides** (project confidentiality, campaign privacy, client/partner logo approval withdrawal, testimonial consent withdrawal, metric verification revocation, media private/archived) overriding historical published snapshots immediately.
3. **Public Content Resolver Suite:**
   - Build `App\Services\PublicContent\*` resolvers & explicit DTOs (`PageResolver`, `ServiceResolver`, `IndustryResolver`, `PortfolioResolver`, `FilmCampaignResolver`, `SocialProofResolver`, `MediaDescriptorResolver`, `CtaResolver`, `SeoResolver`).
   - Verify zero private/admin/draft/demo/unverified leaks in serialized public payloads.

## Checkpoint 09E.1F — Comprehensive Tests, Browser Verification, Audits & Final Reports
1. **Comprehensive Automated Test Suites (Pest):**
   - Advanced CMS editorial review, isolation & publication tests.
   - Deterministic scheduled publication & concurrency tests.
   - Revision diff, restore, optimistic locking & rich text XSS tests.
   - Administrator lifecycle, RBAC, escalation & IDOR security tests.
   - Cross-module Workflows A–E end-to-end integration tests.
   - Media upload security, private delivery, physical filesystem import/conversion & CRM security/CSV-injection/conversion tests.
   - Public content resolver & privacy override serialization tests.
   - Real MySQL 8.4 integration tests on disposable isolated schema (`visual_vibe_media_phase09b_test` on `:33409`, 0 skipped tests).
2. **Full Browser & UX Verification:**
   - Start `php artisan serve` on `http://127.0.0.1:8000` with isolated MySQL 8.4 + isolated test accounts (Super Admin + restricted role).
   - Verify all administration modules, workflows, responsive viewports (1920, 1440, 1280, 1024, 768, 390, 320), console/hydration/404 cleanliness, and WCAG 2.2 AA keyboard/accessibility checks.
3. **Quality Assurance Commands & Final Authoritative Documentation:**
   - Execute and record every QA command (`about`, `route:list`, `migrate:status`, `schedule:list`, `test`, `pint`, `phpstan`, `types:check`, `lint`, `format:check`, `build`, `build:ssr`, `inertia:check-ssr`, `composer audit`, `npm audit`, `media:verify-storage`).
   - Produce all required authoritative docs: `PHASE_09E1_REPORT.md`, `ADMIN_FEATURE_MATRIX.md`, `ADMIN_INTEGRATION_AUDIT.md`, `ADMIN_SECURITY_AUDIT.md`, `DATABASE_INTEGRITY_REPORT.md`, `ADMIN_BROWSER_TEST_REPORT.md`, `PUBLIC_FRONTEND_CONTRACTS.md`, `PUBLIC_FRONTEND_READINESS.md`, plus updated core docs (`PUBLICATION_WORKFLOW.md`, `ASSET_INVENTORY.md`, `ROUTE_CONVENTIONS.md`, `DEVELOPMENT_ROADMAP.md`, `AGENTS.md`, `README.md`).
   - Render final evidence-based Phase 09J readiness decision across all 10 mandatory gates and stop.
