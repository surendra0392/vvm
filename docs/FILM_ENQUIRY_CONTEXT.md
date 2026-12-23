# Film Campaign Enquiry Context & Phased CTA Integration

## Server-Side Contextual URL Contract (`PublicFilmPromotionsResolver::buildFilmEnquiryCta`)
- **Strict Parameter Allowlist**: Uses `EnquiryType::FilmPromotion->value` (`film_promotion`) and canonical service slug `film-entertainment-promotions` (`PublicFilmPromotionsResolver::SERVICE_SLUG`), producing no raw numeric IDs or unvalidated parameters.
- **Intended Phase 09O Route**:
  - Primary CTA (`Discuss Your Film Campaign`): `/contact?type=film_promotion&service=film-entertainment-promotions`
  - Secondary Closing CTA (`Get in Touch`): `/contact`

---

## Pre-Phase-09O Safe Fallback Behavior
Because `public.contact.show` is reserved for Phase 09O (`Route::has('public.contact.show') === false`):
1. `contextual_cta.intended_href` preserves `/contact?type=film_promotion&service=film-entertainment-promotions`.
2. `contextual_cta.href` emits `mailto:info@visualvibemedia.in?subject=Film%20%26%20Entertainment%20Promotion%20Campaign%20Enquiry` (`is_external = true`, `available = true`).
3. Section 01 (`film-promotions-hero`) and Section 12 (`film-campaign-cta`) automatically rewrite `/contact*` URLs via `resolveSectionCta()` so visitors never encounter a `404` CTA, while seamlessly upgrading to `/contact?...` the moment Phase 09O registers `public.contact.show`.

---

## Future Phase 09O CRM Integration (`FilmEnquiryDetail`)
When the public enquiry endpoint ships in Phase 09O, submissions initiated with `type=film_promotion` map cleanly onto the existing Phase 09I `Enquiry` + `FilmEnquiryDetail` schema (`film_title`, `production_house`, `language`, `genre`, `release_date`, `current_campaign_stage` backed by `CampaignStage` enum, and `promotional_requirements`) without creating a separate CRM table.
