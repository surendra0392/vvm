# Film Promotions CMS & Admin Integration

## Shared Editorial Workflow & Revision Isolation
`pages.slug = 'film-promotions'` (`id = 6`, `PageType::FilmPromotions`) and individual `FilmCampaign` entities use the Phase 09E.1 unified editorial pipeline (`ContentGraphService`, `PublicationValidator`, `EditorialReviewService`, `PublicationService`):
- Working-draft edits to headings, lifecycle descriptions, capability/deliverable items, section visibility/ordering, or campaign metadata never mutate live `GET /film-promotions` responses until approved and published through an immutable `ContentRevision`.
- `PublicationValidator` enforces canonical `/film-promotions` routing rules on `Service` (`film-entertainment-promotions`), rejects private/pending media assignments at publish time, and enforces non-demo checks on `FilmCampaign`.

---

## Admin Preview Routes & Authoring UI
1. **CMS Page Preview (`GET /admin/pages/{page}/preview`, `admin.pages.preview`)**:
   - Wired in `PagePreviewController` for `PageType::FilmPromotions` via `PublicFilmPromotionsResolver::resolveAdminPreview()`.
   - Renders all 12 draft sections, all 6 `08G` assets (including private `08G-02..06` via authenticated `/admin/media/{id}/file`), and all 8 proposed draft FAQs inside `resources/js/pages/admin/pages/preview.tsx`.
   - Emits `X-Robots-Tag: noindex, nofollow` and `Cache-Control: no-store, private`.
2. **Film Campaign Preview (`GET /admin/film-campaigns/{campaign}/preview`, `admin.film-campaigns.preview`)**:
   - Wired in `CatalogPreviewController::filmCampaign()` via `PublicFilmPromotionsResolver::resolveCampaignAdminPreview()`.
   - Renders `FilmCampaignShowcase` expanded inside `resources/js/pages/admin/catalog/preview.tsx` (`catalogType = 'film-campaign'`) with `X-Robots-Tag: noindex, nofollow` and `Cache-Control: no-store, private`.
3. **Film Campaign Admin Editor (`resources/js/pages/admin/film-campaigns/show.tsx`)**:
   - Adds a **`Preview Draft`** button in the action toolbar.
   - Exposes `MediaAssignmentPicker` controls for **Official Campaign Poster** (`poster`), **Hero Banner** (`hero`), **Campaign Stills & Gallery** (`gallery`), **Press & Premiere Stills** (`press`), **Campaign Video** (`video`), and **Video Poster** (`thumbnail`).
4. **Idempotent Foundational Seeder (`database/seeders/FilmPromotionsPageSeeder.php`)**:
   - Non-destructively provisions the 12 draft sections, `SeoMetadata`, and 8 draft FAQs (`faq_categories.slug = 'film-promotions'`) linked to `pages.id = 6` and `services.id = 3`.
   - Preserves admin edits across re-runs, leaves `pages.id = 6` and FAQs in `draft`, leaves `08G-02..06` `private`, and seeds `0` fake campaigns.
