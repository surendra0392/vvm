# Publication & Editorial Workflow Architecture (Phase 09E.1)

Visual Vibe Media separates **live public availability** from **working draft edits**, **editorial review**, **scheduled publication**, and **operational campaign status** across all 9 publishable content types (`page`, `service`, `industry`, `portfolio-project`, `case-study`, `film-campaign`, `reusable-block`, `faq`, `testimonial`).

## 1. Two-Track State Architecture & Snapshot Isolation
- **Live Published Revision (`published_revision_id`):** Points to one exact immutable Schema v2 snapshot in `content_revisions` capturing parent attributes, structured child sections, repeatable items/hero slides, media assignments, curated relationships, and revision-controlled SEO metadata.
- **Working Draft Isolation (`has_unpublished_changes`, `lock_version`):** Editing a currently published record updates working draft columns/sections and increments `lock_version` (enforcing HTTP 409 optimistic concurrency) without altering `published_revision_id` or changing what `PublicContentResolver` serves live.
- **Operational Decoupling (Film Campaigns):** `FilmCampaign::campaign_status` (`planned`, `in_progress`, `completed`, `cancelled`, `archived`) operates independently from `publication_status` (`draft`, `in_review`, `published`, `archived`). Operational updates and private `distribution_notes` never alter or leak into public presentations.

## 2. Editorial Review Lifecycle (`content_reviews`)
1. **Submit for Review (`content-reviews.submit`):** Captures an immutable v2 snapshot and creates a `pending` `ContentReview` linked to that exact `content_revision_id`. Later working draft edits flag `draft_moved_ahead` without replacing the submitted snapshot.
2. **Review Decisions (`content-reviews.approve`):** Reviewers inspect the exact submitted revision + structured diff vs published (`RevisionDiffService`) + validation issues (`PublicationValidator`) and choose **Approve**, **Request Changes**, **Reject**, or **Revoke Approval**.
3. **Separation of Duties & Small-Agency Policy:** Submitters cannot self-approve their own submissions unless operating as a Super Administrator under the explicit documented single-owner policy. Direct publication (`direct_publish`) is restricted to explicitly authorized publishers (`Super Administrator`).
4. **Revocation Safety:** Revoking an approval immediately transitions the review to `revoked` and cancels any dependent `pending` `PublicationSchedule`.

## 3. Scheduled Publication (`publication_schedules`)
- Only explicitly **approved** immutable revisions may be scheduled (`content-reviews.schedule`) for a future timestamp (presented in `Asia/Kolkata`, persisted in `UTC`).
- `publication_schedules.active_lock_key` enforces single active schedule uniqueness per entity in MySQL 8.4.
- `php artisan content:publish-scheduled` runs every minute (`withoutOverlapping`), acquires row locks (`lockForUpdate`), revalidates approval status, scheduling administrator authority, live confidentiality, demo flags, consent, and media visibility, publishes the exact scheduled revision transactionally, and records `published` or `failed` without ever corrupting an existing live revision.

## 4. Revision Comparison, Restoration & Rich Text
- **Revision Diff (`RevisionDiffService`):** Produces human-readable diffs across attributes, added/removed/reordered/visibility-changed sections, repeatable items, media thumbnails, relationships, and SEO metadata.
- **Safe Restoration (`ContentGraphService::restoreRevision`):** Preserves current working draft as a historical snapshot, restores target snapshot into working draft, creates a new revision record, warns about missing/private media, resets testimonial approval to `pending`, and NEVER auto-publishes.
- **Governed Rich Text (`RichTextSanitizer`):** Server-side DOM allowlist sanitizes all rich text fields on write and validates on publish; safe AST nodes (`toAst()`) render via `RichTextRenderer` with zero `dangerouslySetInnerHTML`.

## 5. Domain-Specific Live Privacy Overrides
Even when a historical published revision exists, `PublicContentResolver` enforces current security & consent state immediately:

| Domain | Mandatory Live Public Conditions |
| --- | --- |
| Page, service, industry, reusable block, FAQ | `status = published`, due `published_at`, not soft-deleted |
| Portfolio project | Published, `confidentiality_level = public`, `is_demo = false` |
| Case study | Published and eligible parent portfolio project |
| Film campaign | `publication_status = published`, `is_demo = false`, eligible linked project if present |
| Film activity | `is_public = true` and eligible parent campaign |
| Project or film metric | `is_public = true`, `verification_status = verified`, due `verified_at`, eligible parent |
| Client or partner logo | `status = active`, `is_public = true`, due `logo_publication_approved_at` |
| Testimonial | Published, `approval_status = approved`, due `publication_permission_at` |
| Media asset | `asset_status = active`, `visibility = public`, physical `public_delivery` file present |
