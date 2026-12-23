# Film & Entertainment Promotions Public Architecture (`GET /film-promotions`)

## Overview
Phase 09N implements the dedicated canonical **Film & Entertainment Promotions** experience on `GET /film-promotions` (`public.film-promotions`) using the Laravel 13 + Inertia 3 + React 19 + Tailwind CSS v4 architecture established in Phases 09A–09M.

---

## Backend Layering & Single Source of Truth

1. **Controller**: `App\Http\Controllers\Public\FilmPromotionsPublicController` (`__invoke(PublicFilmPromotionsResolver $resolver): Response`)
   - Renders `resources/js/pages/public/film-promotions/index.tsx`.
   - Sets `headerVariant` to `'transparent'` when `is_published && has_hero`, falling back to `'solid'` when `pages.slug = 'film-promotions'` remains `draft`.
2. **Domain Resolvers**:
   - `App\Services\PublicContent\PublicFilmPromotionsResolver` orchestrates `resolvePublic()`, `resolveAdminPreview()`, `resolveCampaignAdminPreview()`, `buildFilmEnquiryCta()`, and Schema.org JSON-LD (`BreadcrumbList`, `Service`, optional `ItemList` / `VideoObject` / `FAQPage`).
   - `App\Services\PublicContent\PublicContentResolver::projectFilmCampaign()` supplies the canonical public DTO for `FilmCampaign` rows shared identically across `/` (`HomeFilmPromotions`) and `/film-promotions`, preventing duplicate serialization or inconsistent gating rules.
3. **Strict Anti-Hallucination & Schema Integrity**:
   - JSON-LD uses `@type: Service` (`Film & Entertainment Promotions`), **never** `@type: Movie` and **never** emits fabricated ratings, review counts, box-office figures, or awards.
   - This experience promotes Visual Vibe Media's agency promotional services — it is never a movie ticketing, streaming, or entertainment news portal.

---

## Frontend Composition Architecture (`resources/js/components/public/film-promotions/`)
- `FilmPromotionsComposition.tsx`: Orchestrates all 12 CMS-configured sections in `sort_order`, delegates any extra admin-authored blocks cleanly to `CmsSectionRenderer`, and renders an honest launch-ready fallback (`is_published = false`) exposing zero private imagery or draft sections.
- Distinct visual section modules:
  - `FilmPromotionsHero.tsx`: Widescreen `CinematicHero` (`height="media"`) with `08G-01` red-carpet premiere visual and `#film-lifecycle-overview` anchor action.
  - `FilmPromotionsIntroduction.tsx`: Light ivory editorial positioning with link to distinct `/industries/film-entertainment`.
  - `FilmLifecycleOverview.tsx`: Numbered 3-stage obsidian timeline (`01`, `02`, `03`) with gold connectors and accessible stage jump anchors.
  - `FilmPromotionStageSection.tsx`: Three deliberately distinct stage compositions (`pre-release` graphite split + deliverables block, `theatrical` widescreen obsidian frame + capability grid, `post-release` light ivory asymmetric composition + reporting scope box).
  - `FilmCollaborationsSection.tsx`: Graphite editorial split highlighting Celebrity & Influencer work, a dedicated **Meme Marketing & Digital Culture** block, and conditional approved collaborations.
  - `FilmPublicitySection.tsx`: Obsidian publicity showcase with optional press/interview coverage cards (`coverage_kind` badge).
  - `FilmMarketingServices.tsx`: Multi-disciplinary compact `ServiceCard` showcase excluding `film-entertainment-promotions` and preserving `N-HOUSE PR & PUBLIC RELATIONS` verbatim.
  - `FeaturedFilmCampaigns.tsx` & `FilmCampaignShowcase.tsx`: Reuses Phase 09M `ProjectLightbox`, `VideoPresentation`, `StatisticsBand`, and `PortfolioCard` when genuine campaigns exist; omits completely (`null`) on empty campaign baselines.
  - `FilmPromotionFAQs.tsx` & `FilmCampaignCTA.tsx`: Accessible `FaqAccordion` + Champagne `CtaSection`.
