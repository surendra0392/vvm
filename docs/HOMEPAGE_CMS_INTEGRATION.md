# Homepage CMS Integration, Draft Isolation & Admin Preview

## 1. Authoritative Data Resolution (`PublicHomepageResolver`)
All homepage state is assembled server-side in `App\Services\PublicContent\PublicHomepageResolver`:
- **Database Safety:** Guards table availability cleanly (`Schema::hasTable('pages')`) so early framework boot and unit contexts without migrated tables degrade safely without exceptions.
- **Working-Draft Isolation (`resolvePublic()`):**
  - Calls `PublicContentResolver::resolvePage('home')`, which requires `status = published`, `published_at <= now()`, and reads **Schema v2 `publishedRevision->snapshot`** rather than live mutable `page_sections` or `page_section_items`.
  - Editing slide titles, reordering sections, disabling sections, or changing CTA links in the Admin Sections editor updates only the working draft until reviewed, approved, and published via `EditorialReviewService` / `PublicationService`.
  - Until the `home` `Page` record is published, `GET /` returns `is_published: false` and renders ONLY the safe launch fallback (`tagline`, `email`, `seo`), leaking **zero** draft section copy or private media.
- **Safe Configuration Projection:** `PublicContentResolver::projectSafeConfiguration()` filters JSON configuration down to explicit allowlisted UI keys (`surface_theme`, `highlighted_phrase`, `autoplay`, `interval_ms`, `max_items`, `related_service_slugs`, `focal_x`, `focal_y`, `secondary_cta`). Arbitrary styles, classes, or scripts are ignored.

---

## 2. Dynamic Collection Filtering & Confidentiality Rules
1. **Services (`resolveServices()`):** Published records ordered by `sort_order`. Preserves exact title `N-HOUSE PR & PUBLIC RELATIONS` and routes `film-entertainment-promotions` canonically to `/film-promotions`.
2. **Industries (`resolveIndustries()`):** Published records ordered by `sort_order`.
3. **Portfolio (`resolvePortfolioProjects()`):** Excludes `is_demo = true`, `confidentiality_level !== 'public'`, and unpublished/archived items. Live confidentiality toggles immediately override historical page snapshots.
4. **Film Campaigns (`resolveFilmCampaigns()`):** Excludes demo/unpublished campaigns and strips internal `distribution_notes`, private activities, and unverified metrics.
5. **Social Proof (`resolveSocialProof()`):** Includes active `Client` and `Partner` logos ONLY when `is_public = true` and `logo_publication_approved_at <= now()`; includes `Testimonial` records ONLY when published with `approval_status = approved` and `publication_permission_at <= now()`.

---

## 3. Phased Route Availability & Safe CTA Mapping
Until Phases 09L–09O register inner public routes, `PublicHomepageResolver::applyPhasedCtaAvailability()` keeps CMS CTAs valid without modifying stored revision copy:
- `/contact` -> resolves to `/contact` when `Route::has('public.contact.show')`, otherwise `mailto:info@visualvibemedia.in`.
- `/about`, `/services`, `/industries`, `/film-promotions` -> resolve to their named Laravel route when registered, otherwise smoothly anchor to the matching enabled homepage section (`#who-we-are`, `#our-services`, `#industries-we-serve`, `#film-promotions-spotlight`) or mark `available: false` if omitted.
- `/portfolio` -> resolves to `/portfolio` when registered, or `#selected-work` ONLY when genuine eligible portfolio projects exist (`available: false` when empty).

---

## 4. Authorized Admin Homepage Preview (`/admin/pages/{page}/preview`)
- **Controller:** `App\Http\Controllers\Admin\PagePreviewController` (`admin.pages.preview`, middleware `AdminPermission:all,pages.view`, `AdminSessionRequired`, `AdminTwoFactorRequired`).
- **Response Headers:** Always sets `X-Robots-Tag: noindex, nofollow` and `Cache-Control: no-store, private`.
- **Snapshot Modes:**
  - Default (`working_draft`): captures live current sections, items, and draft copy via `ContentGraphService::captureSnapshot($page)`.
  - `?revision={id}` (`published_revision` or `historical_revision`): loads the immutable historical `ContentRevision` belonging strictly to that page (`404` otherwise).
- **Private Media Preview:** `resolveAdminPreviewMediaDescriptor()` emits authenticated admin media endpoints (`/admin/media/{id}/file?variant=hero|card|thumb`) ONLY when `MediaService::canAdminAccessAsset($admin, $asset)` passes, allowing reviewers to visually verify private draft imagery before promoting media visibility to `Public`.
- **Pre-Launch Catalog Preview:** When zero Services or Industries are published yet, `resolveAdminPreview()` renders ordered draft catalog items in preview with `preview_uses_draft_catalog: true` and an explicit notice in `resources/js/pages/admin/pages/preview.tsx`. Confidentiality and demo restrictions remain enforced even in preview.

---

## 5. Idempotent Foundational Seeder (`Database\Seeders\HomepageSeeder`)
- Seed command: `php artisan db:seed --class=HomepageSeeder` (kept separate from `DatabaseSeeder` so baseline test suites expecting zero pre-populated homepage sections remain intact, and safe to invoke repeatedly at any time).
- **Guarantees:**
  - Creates the `home` SEO metadata only when missing.
  - Seeds all 11 homepage sections ONLY when `$home->sections()->count() === 0` (preserving all subsequent administrator edits, reorders, and section deletions).
  - Backfills blank `short_description` / `icon_key` and canonical `card` media assignments on the 9 Services and 6 Industries only when unset.
  - Leaves `Page('home')`, all 9 Services, all 6 Industries in `draft`, and all 64 `MediaAssets` in `private`.
