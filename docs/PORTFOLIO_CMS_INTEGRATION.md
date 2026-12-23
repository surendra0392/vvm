# Portfolio CMS Integration Architecture

## Shared Editorial & Revision Pipeline
The `Our Work` page (`pages.slug = 'portfolio'`, `PageType::Portfolio`) and individual `PortfolioProject` / `CaseStudy` entities integrate directly with the Phase 09E.1 shared publication and revision-isolation architecture (`ContentGraphService`, `PublicationValidator`, `EditorialReviewService`, `PublicContentResolver`).

---

## Immutable Revision Isolation
1. **CMS Page (`pages.slug = 'portfolio'`)**:
   - Administrators edit the working draft (`portfolio-hero`, `portfolio-introduction`, `featured-projects`, `portfolio-showcase`, `featured-case-studies`, `agency-showreel`, `clients-partnerships`, `portfolio-cta`), submit revisions for editorial review, approve, schedule, or publish snapshots (`published_revision_id`).
   - Unapproved edits to the `portfolio` working draft never alter live `GET /portfolio` output until published.
2. **Portfolio Projects & Case Studies (`admin/portfolio/{project}`)**:
   - `resources/js/pages/admin/portfolio/show.tsx` provides:
     - Working-draft `Card Thumbnail`, `Project Video`, and `Video Poster` `MediaAssignmentPicker` slots alongside `Hero`, `Featured`, and `Gallery`.
     - Structured rich-text editors for `Objectives` and `Conclusion` in addition to `Summary`, `Challenge`, `Strategy`, and `Execution`.
     - Direct **`Preview Draft`** button opening `/admin/portfolio/{project}/preview` (`admin.portfolio.preview`).
   - `PublicContentResolver::resolvePortfolioProject()` reads from the published revision snapshot (`snapshot['client']`, `snapshot['case_study']`, `snapshot['metrics']`, `snapshot['testimonials']`, `snapshot['film_campaigns']`, `snapshot['seo']`) during public requests, and uses working-draft mode strictly on `/admin/portfolio/{project}/preview` (`forAdminPreview = true`).

---

## Section Configuration Allowlist
`PublicContentResolver::projectSafeConfiguration()` enforces a strict allowlist of CMS section settings for `portfolio` sections, rejecting arbitrary CSS, HTML, or script strings:
- `hero_variant` (`cinematic`, `editorial`, `split`)
- `surface_theme` (`graphite`, `champagne`, etc.)
- `highlighted_phrase`
- `max_items`
- `show_filters` (boolean)
- `show_search` (boolean)
- `per_page` (bounded positive integer, default `9`)
- `gallery_layout` (`editorial`, `grid`, `masonry`)
- `image_fit` (`cover`, `contain`)
- `video_provider` (`vimeo`, `youtube`, `self_hosted`)
- `video_url` (validated via `PublicContentResolver::isApprovedVideoUrl()`)

---

## Admin Preview Routes
- **Our Work Page Preview**: `GET /admin/pages/{page}/preview` (`PagePreviewController`, `PageType::Portfolio` resolved via `PublicPortfolioResolver::resolvePagePreview()`).
- **Project Detail Preview**: `GET /admin/portfolio/{project}/preview` (`CatalogPreviewController`, `admin.portfolio.preview` resolved via `PublicPortfolioResolver::resolveProjectPreview()`).
- Both preview endpoints require authenticated administrator authorization and respond with `X-Robots-Tag: noindex, nofollow` and `Cache-Control: no-store, private`.
